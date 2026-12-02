using System;
using System.Diagnostics;
using System.IO;
using System.Reflection;
using System.Security.Cryptography;
using System.Text;
using System.Windows.Forms;
using Microsoft.Win32;

namespace UTE.DatabaseBackup.Setup
{
    internal static class SetupProgram
    {
        [STAThread]
        private static void Main()
        {
            string temp = Path.Combine(Path.GetTempPath(), "UTEDatabaseBackupSetup_" + Guid.NewGuid().ToString("N"));
            Directory.CreateDirectory(temp);

            Extract("UTEDatabaseBackup.exe", Path.Combine(temp, "UTEDatabaseBackup.exe"));
            Extract("auto-backup.ps1", Path.Combine(temp, "auto-backup.ps1"));
            Extract("cek-backup.cmd", Path.Combine(temp, "cek-backup.cmd"));

            string dest = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "UTE", "DatabaseBackup");
            Directory.CreateDirectory(dest);
            foreach (var nama in new[] { "UTEDatabaseBackup.exe", "auto-backup.ps1", "cek-backup.cmd" })
            {
                File.Copy(Path.Combine(temp, nama), Path.Combine(dest, nama), true);
            }

            // Pengaturan awal diambil dari .env repo tempat installer dijalankan.
            try
            {
                string originalDir = Path.GetDirectoryName(Application.ExecutablePath);
                string root = Path.GetFullPath(Path.Combine(originalDir, @"..\..\..\..\.."));
                string envPath = Path.Combine(root, ".env");
                string secret = "", url = "https://uteparts.id", node = "STORE-01";
                if (File.Exists(envPath))
                {
                    foreach (var baris in File.ReadAllLines(envPath))
                    {
                        if (baris.StartsWith("SYNC_API_SECRET=", StringComparison.OrdinalIgnoreCase))
                            secret = baris.Substring("SYNC_API_SECRET=".Length).Trim().Trim('"', '\'');
                        else if (baris.StartsWith("SYNC_REMOTE_URL=", StringComparison.OrdinalIgnoreCase))
                        {
                            string v = baris.Substring("SYNC_REMOTE_URL=".Length).Trim().Trim('"', '\'');
                            if (v.Length > 0) url = v;
                        }
                        else if (baris.StartsWith("SYNC_NODE_ID=", StringComparison.OrdinalIgnoreCase))
                        {
                            string v = baris.Substring("SYNC_NODE_ID=".Length).Trim().Trim('"', '\'');
                            if (v.Length > 0) node = v;
                        }
                    }
                }
                string enc = secret.Length > 0
                    ? Convert.ToBase64String(ProtectedData.Protect(Encoding.UTF8.GetBytes(secret), null, DataProtectionScope.CurrentUser))
                    : "";
                var sb = new StringBuilder();
                sb.AppendLine("IntervalMinutes=360");
                sb.AppendLine("RunOnExit=False");
                sb.AppendLine("RunOnStart=True");
                sb.AppendLine("TargetDir=" + Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.MyDocuments), "UTEDatabaseBackups"));
                sb.AppendLine("KeepDays=7");
                sb.AppendLine("RemoteUrl=" + url);
                sb.AppendLine("NodeId=" + node);
                sb.AppendLine("ApiSecret=" + enc);
                File.WriteAllText(Path.Combine(dest, "settings.ini"), sb.ToString(), Encoding.UTF8);
            }
            catch { }

            string exe = Path.Combine(dest, "UTEDatabaseBackup.exe");
            var runKey = Registry.CurrentUser.OpenSubKey(@"Software\Microsoft\Windows\CurrentVersion\Run", true);
            if (runKey != null)
            {
                runKey.SetValue("UTEDatabaseBackup", "\"" + exe + "\"");
                runKey.Close();
            }

            try
            {
                string startMenu = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData), "Microsoft", "Windows", "Start Menu", "Programs");
                string lnk = Path.Combine(startMenu, "UTE Database Backup.lnk");
                string ps = "$w=New-Object -ComObject WScript.Shell; $s=$w.CreateShortcut('" + lnk.Replace("'", "''") + "'); $s.TargetPath='" + exe.Replace("'", "''") + "'; $s.WorkingDirectory='" + dest.Replace("'", "''") + "'; $s.Save()";
                var psi = new ProcessStartInfo();
                psi.FileName = "powershell.exe";
                psi.Arguments = "-NoProfile -ExecutionPolicy Bypass -Command " + ps;
                psi.UseShellExecute = false;
                psi.CreateNoWindow = true;
                Process.Start(psi);
            }
            catch { }

            try { Process.Start(exe); } catch { }
            try { Directory.Delete(temp, true); } catch { }

            try { File.WriteAllText(Path.Combine(dest, "install.txt"), "UTE Database Backup terpasang: " + DateTime.Now.ToString("s")); } catch { }
        }

        private static void Extract(string resourceName, string target)
        {
            using (Stream stream = Assembly.GetExecutingAssembly().GetManifestResourceStream(resourceName))
            {
                if (stream == null) throw new Exception("Resource tidak ditemukan: " + resourceName);
                using (var file = new FileStream(target, FileMode.Create, FileAccess.Write))
                {
                    byte[] buffer = new byte[8192];
                    int read;
                    while ((read = stream.Read(buffer, 0, buffer.Length)) > 0) file.Write(buffer, 0, read);
                }
            }
        }
    }
}
