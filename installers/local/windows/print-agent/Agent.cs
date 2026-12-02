using System;
using System.Collections.Generic;
using System.Drawing;
using System.Drawing.Printing;
using System.IO;
using System.Net;
using System.Net.Sockets;
using System.ComponentModel;
using System.Runtime.InteropServices;
using System.Text;
using System.Threading;
using System.Web.Script.Serialization;
using System.Windows.Forms;

namespace Bremspace.PrintAgent
{
    internal static class Program
    {
        private const int Port = 19190;
        private static readonly object PrintLock = new object();
        private static List<string> currentLines;
        private static Font currentFont;
        private static float posY;
        private static Image currentImage;
        private static MemoryStream imageStream;
        private static TcpListener listener;
        private static NotifyIcon tray;
        private static volatile bool running = true;

        [STAThread]
        private static void Main()
        {
            Application.EnableVisualStyles();

            listener = new TcpListener(IPAddress.Loopback, Port);
            try
            {
                listener.Start();
            }
            catch (Exception)
            {
                MessageBox.Show(
                    "Bremspace Print Agent sudah berjalan.\nCari ikon di system tray (pojok kanan bawah).",
                    "Bremspace Print Agent",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Information);
                return;
            }

            tray = new NotifyIcon();
            tray.Icon = SystemIcons.Application;
            tray.Text = "Bremspace Print Agent — aktif";
            tray.Visible = true;

            MenuItem itemStatus = new MenuItem("Buka Status", OnOpenStatus);
            MenuItem itemExit = new MenuItem("Keluar", OnExit);
            tray.ContextMenu = new ContextMenu(new MenuItem[] { itemStatus, itemExit });
            tray.DoubleClick += OnOpenStatus;
            tray.ShowBalloonTip(6000, "Bremspace Print Agent", "Agent aktif di port 19190. Printer siap dipakai.", ToolTipIcon.Info);

            Thread serverThread = new Thread(ServerLoop);
            serverThread.IsBackground = true;
            serverThread.Start();

            Application.Run();

            running = false;
            try { listener.Stop(); } catch (Exception) { }
            tray.Visible = false;
            tray.Dispose();
        }

        private static void OnOpenStatus(object sender, EventArgs e)
        {
            using (StatusForm form = new StatusForm())
            {
                form.ShowDialog();
            }
        }

        private static void OnExit(object sender, EventArgs e)
        {
            running = false;
            try { listener.Stop(); } catch (Exception) { }
            Application.ExitThread();
        }

        private static void ServerLoop()
        {
            while (running)
            {
                try
                {
                    TcpClient client = listener.AcceptTcpClient();
                    ThreadPool.QueueUserWorkItem(HandleClient, client);
                }
                catch (Exception)
                {
                    if (running) Thread.Sleep(200);
                }
            }
        }

        private static void HandleClient(object state)
        {
            TcpClient client = (TcpClient)state;
            try
            {
                client.ReceiveTimeout = 15000;
                NetworkStream stream = client.GetStream();
                byte[] buffer = new byte[8192];
                MemoryStream request = new MemoryStream();

                while (true)
                {
                    int read = stream.Read(buffer, 0, buffer.Length);
                    if (read <= 0) break;
                    request.Write(buffer, 0, read);
                    byte[] all = request.ToArray();
                    int headerEnd = IndexOf(all, Encoding.ASCII.GetBytes("\r\n\r\n"));
                    if (headerEnd >= 0)
                    {
                        int contentLength = 0;
                        string head = Encoding.ASCII.GetString(all, 0, headerEnd);
                        Dictionary<string, string> headers = ParseHeaders(head);
                        string len;
                        if (headers.TryGetValue("Content-Length", out len))
                        {
                            int.TryParse(len, out contentLength);
                        }
                        int bodyStart = headerEnd + 4;
                        if (all.Length >= bodyStart + contentLength)
                        {
                            HandleRequest(stream, all, bodyStart, contentLength, headers);
                            break;
                        }
                    }
                    if (request.Length > 12 * 1024 * 1024) break;
                }
            }
            catch (Exception ex)
            {
                try
                {
                    SendJson(client.GetStream(), 500, ErrorBody(ex.Message), "*");
                }
                catch (Exception) { }
            }
            finally
            {
                try { client.Close(); } catch (Exception) { }
            }
        }

        private static bool OriginDiizinkan(string origin)
        {
            Uri uri;
            if (!Uri.TryCreate(origin, UriKind.Absolute, out uri)) return false;

            if (uri.Scheme == "http" &&
                (uri.Host == "localhost" || uri.Host == "127.0.0.1" || uri.Host == "::1")) return true;

            if (uri.Scheme == "https" &&
                (uri.Host == "uteparts.id" || uri.Host.EndsWith(".uteparts.id", StringComparison.OrdinalIgnoreCase))) return true;

            return false;
        }

        private static void HandleRequest(NetworkStream stream, byte[] all, int bodyStart, int contentLength, Dictionary<string, string> headers)
        {
            string origin = "*";
            string originValue;
            if (headers.TryGetValue("Origin", out originValue) && !string.IsNullOrEmpty(originValue))
            {
                // Tolak SEBELUM memproses — CORS saja tidak cukup, efek samping
                // (cetak) sudah terjadi walau browser tidak bisa membaca respons.
                if (!OriginDiizinkan(originValue))
                {
                    SendJson(stream, 403, ErrorBody("Origin tidak diizinkan"), "null");
                    return;
                }
                origin = originValue;
            }

            string head = Encoding.ASCII.GetString(all, 0, IndexOf(all, Encoding.ASCII.GetBytes("\r\n\r\n")));
            string[] parts = head.Split(' ');
            string method = parts.Length > 0 ? parts[0] : "GET";
            string path = parts.Length > 1 ? parts[1] : "/";
            if (path.IndexOf('?') >= 0) path = path.Substring(0, path.IndexOf('?'));

            if (method == "OPTIONS")
            {
                SendJson(stream, 204, "", origin);
                return;
            }

            if (method == "GET" && path == "/health")
            {
                Dictionary<string, object> body = new Dictionary<string, object>();
                body["ok"] = true;
                body["service"] = "bremspace-print-agent";
                body["version"] = 1;
                SendJson(stream, 200, Json(body), origin);
                return;
            }

            if (method == "GET" && path == "/printers")
            {
                List<string> names = new List<string>();
                foreach (string name in PrinterSettings.InstalledPrinters) names.Add(name);
                Dictionary<string, object> body = new Dictionary<string, object>();
                body["ok"] = true;
                body["printers"] = names;
                SendJson(stream, 200, Json(body), origin);
                return;
            }

            if (method == "POST" && path == "/print-raw")
            {
                string jsonRaw = Encoding.UTF8.GetString(all, bodyStart, contentLength);
                JavaScriptSerializer serializerRaw = new JavaScriptSerializer();
                serializerRaw.MaxJsonLength = 12 * 1024 * 1024;
                Dictionary<string, object> rawJob = serializerRaw.DeserializeObject(jsonRaw) as Dictionary<string, object>;
                if (rawJob == null)
                {
                    SendJson(stream, 400, ErrorBody("JSON tidak valid"), origin);
                    return;
                }

                string rawPrinter = GetString(rawJob, "printer");
                string base64 = GetString(rawJob, "data");
                if (rawPrinter.Length == 0 || base64.Length == 0)
                {
                    SendJson(stream, 400, ErrorBody("Printer & data base64 wajib diisi"), origin);
                    return;
                }

                lock (PrintLock)
                {
                    try
                    {
                        byte[] bytes = Convert.FromBase64String(base64);
                        string docName = GetString(rawJob, "jobName");
                        if (docName.Length == 0) docName = "Bremspace Struk";
                        RawPrinterHelper.SendBytesToPrinter(rawPrinter, bytes, docName);
                        Dictionary<string, object> rawBody = new Dictionary<string, object>();
                        rawBody["ok"] = true;
                        rawBody["printer"] = rawPrinter;
                        rawBody["output"] = "PRINT_RAW_OK";
                        SendJson(stream, 200, Json(rawBody), origin);
                        return;
                    }
                    catch (Exception ex)
                    {
                        SendJson(stream, 500, ErrorBody(ex.Message), origin);
                        return;
                    }
                }
            }

            if (method == "POST" && path == "/print")
            {
                string json = Encoding.UTF8.GetString(all, bodyStart, contentLength);
                JavaScriptSerializer serializer = new JavaScriptSerializer();
                serializer.MaxJsonLength = 12 * 1024 * 1024;
                object parsed = serializer.DeserializeObject(json);
                Dictionary<string, object> job = parsed as Dictionary<string, object>;
                if (job == null)
                {
                    SendJson(stream, 400, ErrorBody("JSON tidak valid"), origin);
                    return;
                }

                string printer = GetString(job, "printer");
                if (printer.Length == 0)
                {
                    SendJson(stream, 400, ErrorBody("Nama printer wajib diisi"), origin);
                    return;
                }

                lock (PrintLock)
                {
                    try
                    {
                        object linesObj;
                        job.TryGetValue("lines", out linesObj);
                        object imageObj;
                        job.TryGetValue("image", out imageObj);
                        int fontSize = GetInt(job, "fontSize", 9);
                        bool landscape = GetBool(job, "landscape");

                        if (linesObj is object[])
                        {
                            List<string> lines = new List<string>();
                            foreach (object item in (object[])linesObj)
                            {
                                lines.Add(item == null ? "" : item.ToString());
                            }
                            PrintLines(printer, lines, fontSize, landscape);
                        }
                        else if (imageObj is string && ((string)imageObj).StartsWith("data:image/"))
                        {
                            PrintImage(printer, (string)imageObj, landscape);
                        }
                        else
                        {
                            throw new Exception("Payload print kosong (lines/image)");
                        }

                        Dictionary<string, object> body = new Dictionary<string, object>();
                        body["ok"] = true;
                        body["printer"] = printer;
                        body["output"] = "PRINT_OK";
                        SendJson(stream, 200, Json(body), origin);
                        return;
                    }
                    catch (Exception ex)
                    {
                        SendJson(stream, 500, ErrorBody(ex.Message), origin);
                        return;
                    }
                }
            }

            SendJson(stream, 404, ErrorBody("Not found"), origin);
        }

        private static void PrintLines(string printer, List<string> lines, int fontSize, bool landscape)
        {
            using (PrintDocument doc = new PrintDocument())
            {
                doc.PrinterSettings.PrinterName = printer;
                if (!doc.PrinterSettings.IsValid) throw new Exception("Printer tidak valid: " + printer);
                doc.DefaultPageSettings.Landscape = landscape;
                doc.DefaultPageSettings.Margins = new Margins(5, 5, 5, 5);
                currentLines = lines;
                currentImage = null;
                posY = 0;
                currentFont = new Font("Consolas", (float)fontSize);
                try
                {
                    doc.PrintPage += DocPrintPage;
                    doc.Print();
                }
                finally
                {
                    doc.PrintPage -= DocPrintPage;
                    if (currentFont != null) currentFont.Dispose();
                    currentFont = null;
                    currentLines = null;
                }
            }
        }

        private static void PrintImage(string printer, string dataUrl, bool landscape)
        {
            int comma = dataUrl.IndexOf(',');
            if (comma < 0) throw new Exception("Format image tidak dikenal");
            byte[] bytes = Convert.FromBase64String(dataUrl.Substring(comma + 1));
            imageStream = new MemoryStream(bytes);
            currentImage = Image.FromStream(imageStream);
            using (PrintDocument doc = new PrintDocument())
            {
                doc.PrinterSettings.PrinterName = printer;
                if (!doc.PrinterSettings.IsValid) throw new Exception("Printer tidak valid: " + printer);
                doc.DefaultPageSettings.Landscape = landscape;
                doc.DefaultPageSettings.Margins = new Margins(5, 5, 5, 5);
                currentLines = null;
                posY = 0;
                currentFont = null;
                try
                {
                    doc.PrintPage += DocPrintPage;
                    doc.Print();
                }
                finally
                {
                    doc.PrintPage -= DocPrintPage;
                    if (currentImage != null) currentImage.Dispose();
                    if (imageStream != null) imageStream.Dispose();
                    currentImage = null;
                    imageStream = null;
                }
            }
        }

        private static void DocPrintPage(object sender, PrintPageEventArgs e)
        {
            Graphics g = e.Graphics;
            int margin = 6;

            if (currentImage != null)
            {
                float maxW = e.PageBounds.Width - (2 * margin);
                float maxH = e.PageBounds.Height - (2 * margin);
                float ratio = Math.Min(maxW / currentImage.Width, maxH / currentImage.Height);
                g.DrawImage(currentImage, margin, margin, (float)(currentImage.Width * ratio), (float)(currentImage.Height * ratio));
                e.HasMorePages = false;
                return;
            }

            if (currentLines == null)
            {
                e.HasMorePages = false;
                return;
            }

            float lineH = g.MeasureString("Mg", currentFont).Height + 1;
            float bottom = e.PageBounds.Height - margin;
            foreach (string line in currentLines)
            {
                if ((posY + lineH) > bottom)
                {
                    posY = 0;
                    e.HasMorePages = true;
                    return;
                }
                g.DrawString(line, currentFont, Brushes.Black, (float)margin, (float)(margin + posY));
                posY += lineH;
            }
            posY = 0;
            e.HasMorePages = false;
        }

        private static Dictionary<string, string> ParseHeaders(string head)
        {
            Dictionary<string, string> result = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);
            string[] lines = head.Split(new string[] { "\r\n" }, StringSplitOptions.RemoveEmptyEntries);
            for (int i = 1; i < lines.Length; i++)
            {
                int colon = lines[i].IndexOf(':');
                if (colon <= 0) continue;
                string key = lines[i].Substring(0, colon).Trim();
                string value = lines[i].Substring(colon + 1).Trim();
                result[key] = value;
            }
            return result;
        }

        private static int IndexOf(byte[] haystack, byte[] needle)
        {
            for (int i = 0; i <= haystack.Length - needle.Length; i++)
            {
                bool match = true;
                for (int j = 0; j < needle.Length; j++)
                {
                    if (haystack[i + j] != needle[j]) { match = false; break; }
                }
                if (match) return i;
            }
            return -1;
        }

        private static string GetString(Dictionary<string, object> dict, string key)
        {
            object value;
            if (!dict.TryGetValue(key, out value) || value == null) return "";
            return value.ToString().Trim();
        }

        private static int GetInt(Dictionary<string, object> dict, string key, int fallback)
        {
            object value;
            if (!dict.TryGetValue(key, out value) || value == null) return fallback;
            int result;
            if (int.TryParse(value.ToString(), out result)) return result;
            return fallback;
        }

        private static bool GetBool(Dictionary<string, object> dict, string key)
        {
            object value;
            if (!dict.TryGetValue(key, out value) || value == null) return false;
            return value.ToString() == "True" || value.ToString() == "true" || value.ToString() == "1";
        }

        private static string Json(object value)
        {
            return new JavaScriptSerializer().Serialize(value);
        }

        private static string ErrorBody(string message)
        {
            Dictionary<string, object> body = new Dictionary<string, object>();
            body["ok"] = false;
            body["error"] = message;
            return Json(body);
        }

        private static void SendJson(NetworkStream stream, int status, string body, string origin)
        {
            byte[] bytes = Encoding.UTF8.GetBytes(body);
            string reason = status == 200 ? "OK" : (status == 400 ? "Bad Request" : (status == 404 ? "Not Found" : (status == 500 ? "Internal Server Error" : "No Content")));
            StringBuilder header = new StringBuilder();
            header.Append("HTTP/1.1 ").Append(status).Append(' ').Append(reason).Append("\r\n");
            header.Append("Content-Type: application/json; charset=utf-8\r\n");
            header.Append("Content-Length: ").Append(bytes.Length).Append("\r\n");
            header.Append("Access-Control-Allow-Origin: ").Append(origin).Append("\r\n");
            header.Append("Access-Control-Allow-Headers: Content-Type\r\n");
            header.Append("Access-Control-Allow-Methods: GET,POST,OPTIONS\r\n");
            header.Append("Cache-Control: no-store\r\n");
            header.Append("Connection: close\r\n\r\n");
            byte[] headerBytes = Encoding.ASCII.GetBytes(header.ToString());
            stream.Write(headerBytes, 0, headerBytes.Length);
            if (bytes.Length > 0) stream.Write(bytes, 0, bytes.Length);
            stream.Flush();
        }

        private class StatusForm : Form
        {
            private readonly ListBox listBox;

            public StatusForm()
            {
                Text = "Bremspace Print Agent — Status";
                Size = new Size(420, 300);
                StartPosition = FormStartPosition.CenterScreen;
                FormBorderStyle = FormBorderStyle.FixedDialog;
                MaximizeBox = false;
                MinimizeBox = false;

                Label info = new Label();
                info.Text = "Status: AKTIF\nEndpoint: http://127.0.0.1:19190\nPrinter terdeteksi di Windows:";
                info.Location = new Point(16, 16);
                info.Size = new Size(380, 60);
                Controls.Add(info);

                listBox = new ListBox();
                listBox.Location = new Point(16, 84);
                listBox.Size = new Size(370, 150);
                Controls.Add(listBox);

                Button refresh = new Button();
                refresh.Text = "Refresh";
                refresh.Location = new Point(16, 246);
                refresh.Size = new Size(110, 30);
                refresh.Click += RefreshPrinters;
                Controls.Add(refresh);

                Button close = new Button();
                close.Text = "Tutup";
                close.Location = new Point(276, 246);
                close.Size = new Size(110, 30);
                close.Click += delegate { Close(); };
                Controls.Add(close);

                RefreshPrinters(this, EventArgs.Empty);
            }

            private void RefreshPrinters(object sender, EventArgs e)
            {
                listBox.Items.Clear();
                foreach (string name in PrinterSettings.InstalledPrinters) listBox.Items.Add(name);
            }
        }

        /// <summary>
        /// Kirim byte ESC/POS mentah ke driver printer (Winspool).
        /// Menghindari GDI yang bikin struk 58mm berantakan (wrap/font/driver scaling).
        /// </summary>
        internal static class RawPrinterHelper
        {
            [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)]
            private struct DOCINFOW
            {
                [MarshalAs(UnmanagedType.LPWStr)] public string pDocName;
                [MarshalAs(UnmanagedType.LPWStr)] public string pOutputFile;
                [MarshalAs(UnmanagedType.LPWStr)] public string pDataType;
            }

            [DllImport("winspool.drv", CharSet = CharSet.Unicode, SetLastError = true)]
            private static extern bool OpenPrinter(string pPrinterName, out IntPtr phPrinter, IntPtr pDefault);

            [DllImport("winspool.drv", SetLastError = true)]
            private static extern bool ClosePrinter(IntPtr hPrinter);

            [DllImport("winspool.drv", CharSet = CharSet.Unicode, SetLastError = true)]
            private static extern int StartDocPrinter(IntPtr hPrinter, int level, ref DOCINFOW di);

            [DllImport("winspool.drv", SetLastError = true)]
            private static extern bool EndDocPrinter(IntPtr hPrinter);

            [DllImport("winspool.drv", SetLastError = true)]
            private static extern bool StartPagePrinter(IntPtr hPrinter);

            [DllImport("winspool.drv", SetLastError = true)]
            private static extern bool EndPagePrinter(IntPtr hPrinter);

            [DllImport("winspool.drv", SetLastError = true)]
            private static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, int dwCount, out int dwWritten);

            public static void SendBytesToPrinter(string printerName, byte[] bytes, string docName)
            {
                IntPtr handle = IntPtr.Zero;
                if (!OpenPrinter(printerName, out handle, IntPtr.Zero))
                {
                    throw new Win32Exception(Marshal.GetLastWin32Error(), "Gagal membuka printer: " + printerName);
                }

                IntPtr buffer = IntPtr.Zero;
                try
                {
                    DOCINFOW di = new DOCINFOW();
                    di.pDocName = docName;
                    di.pDataType = "RAW";
                    if (StartDocPrinter(handle, 1, ref di) == 0)
                    {
                        throw new Win32Exception(Marshal.GetLastWin32Error(), "Gagal memulai dokumen cetak");
                    }
                    if (!StartPagePrinter(handle))
                    {
                        throw new Win32Exception(Marshal.GetLastWin32Error(), "Gagal memulai halaman cetak");
                    }

                    buffer = Marshal.AllocHGlobal(bytes.Length);
                    Marshal.Copy(bytes, 0, buffer, bytes.Length);
                    int written = 0;
                    if (!WritePrinter(handle, buffer, bytes.Length, out written) || written != bytes.Length)
                    {
                        throw new Win32Exception(Marshal.GetLastWin32Error(), "Gagal menulis byte ke printer");
                    }

                    EndPagePrinter(handle);
                    EndDocPrinter(handle);
                }
                finally
                {
                    if (buffer != IntPtr.Zero) Marshal.FreeHGlobal(buffer);
                    ClosePrinter(handle);
                }
            }
        }
    }
}
