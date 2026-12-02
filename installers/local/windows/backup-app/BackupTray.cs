using System;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Security.Cryptography;
using System.Text;
using System.Windows.Forms;

namespace UTE.DatabaseBackup
{
    internal class Pengaturan
    {
        public int IntervalMinutes = 360;
        public bool RunOnExit = false;
        public bool RunOnStart = true;
        public string TargetDir = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.MyDocuments), "UTEDatabaseBackups");
        public int KeepDays = 7;
        public string RemoteUrl = "https://uteparts.id";
        public string NodeId = "STORE-01";
        public string ApiSecret = "";

        public static Pengaturan Load(string path)
        {
            var p = new Pengaturan();
            if (!File.Exists(path)) return p;
            foreach (var baris in File.ReadAllLines(path))
            {
                int i = baris.IndexOf('=');
                if (i < 1) continue;
                string k = baris.Substring(0, i).Trim();
                string v = baris.Substring(i + 1).Trim();
                switch (k)
                {
                    case "IntervalMinutes": int.TryParse(v, out p.IntervalMinutes); break;
                    case "RunOnExit": bool.TryParse(v, out p.RunOnExit); break;
                    case "RunOnStart": bool.TryParse(v, out p.RunOnStart); break;
                    case "TargetDir": if (v.Length > 0) p.TargetDir = v; break;
                    case "KeepDays": int.TryParse(v, out p.KeepDays); break;
                    case "RemoteUrl": if (v.Length > 0) p.RemoteUrl = v; break;
                    case "NodeId": if (v.Length > 0) p.NodeId = v; break;
                    case "ApiSecret": p.ApiSecret = Decrypt(v); break;
                }
            }
            return p;
        }

        public void Save(string path)
        {
            var sb = new StringBuilder();
            sb.AppendLine("IntervalMinutes=" + IntervalMinutes);
            sb.AppendLine("RunOnExit=" + RunOnExit);
            sb.AppendLine("RunOnStart=" + RunOnStart);
            sb.AppendLine("TargetDir=" + TargetDir);
            sb.AppendLine("KeepDays=" + KeepDays);
            sb.AppendLine("RemoteUrl=" + RemoteUrl);
            sb.AppendLine("NodeId=" + NodeId);
            sb.AppendLine("ApiSecret=" + Encrypt(ApiSecret));
            File.WriteAllText(path, sb.ToString(), Encoding.UTF8);
        }

        private static string Encrypt(string value)
        {
            if (string.IsNullOrEmpty(value)) return "";
            try
            {
                byte[] data = Encoding.UTF8.GetBytes(value);
                byte[] enc = ProtectedData.Protect(data, null, DataProtectionScope.CurrentUser);
                return Convert.ToBase64String(enc);
            }
            catch { return ""; }
        }

        private static string Decrypt(string value)
        {
            if (string.IsNullOrEmpty(value)) return "";
            try
            {
                byte[] enc = Convert.FromBase64String(value);
                byte[] data = ProtectedData.Unprotect(enc, null, DataProtectionScope.CurrentUser);
                return Encoding.UTF8.GetString(data);
            }
            catch { return ""; }
        }
    }

    internal static class Program
    {
        private static NotifyIcon tray;
        private static Timer timer;
        private static Timer startupTimer;
        private static Pengaturan cfg;
        private static string installDir;
        private static string settingsPath;
        private static bool running = false;

        [STAThread]
        private static void Main()
        {
            Application.EnableVisualStyles();
            installDir = AppDomain.CurrentDomain.BaseDirectory;
            settingsPath = Path.Combine(installDir, "settings.ini");
            cfg = Pengaturan.Load(settingsPath);
            if (string.IsNullOrEmpty(cfg.ApiSecret)) SeedFromEnv();

            tray = new NotifyIcon();
            tray.Icon = SystemIcons.Application;
            tray.Text = "UTE Database Backup — aktif";
            tray.Visible = true;

            var menu = new ContextMenu(new[]
            {
                new MenuItem("Cek Sekarang", (s, e) => Jalankan(true)),
                new MenuItem("Pengaturan...", (s, e) => BukaPengaturan()),
                new MenuItem("Buka Folder Backup", (s, e) => BukaFolder()),
                new MenuItem("-"),
                new MenuItem("Keluar", (s, e) => Application.ExitThread()),
            });
            tray.ContextMenu = menu;
            tray.DoubleClick += (s, e) => Jalankan(true);

            timer = new Timer();
            timer.Tick += (s, e) => Jalankan(false);
            TerapkanJadwal();

            tray.ShowBalloonTip(5000, "UTE Database Backup", "Agent backup aktif. Klik ikon untuk cek sekarang.", ToolTipIcon.Info);

            if (cfg.RunOnStart)
            {
                startupTimer = new Timer();
                startupTimer.Interval = 4000;
                startupTimer.Tick += (s, e) => { startupTimer.Stop(); Jalankan(false); };
                startupTimer.Start();
            }

            Application.Run();

            if (timer != null) timer.Stop();
            if (cfg.RunOnExit) Jalankan(false);
            tray.Visible = false;
            tray.Dispose();
        }

        private static void SeedFromEnv()
        {
            try
            {
                string root = Path.GetFullPath(Path.Combine(installDir, @"..\..\..\.."));
                string env = Path.Combine(root, ".env");
                if (!File.Exists(env)) return;
                foreach (var baris in File.ReadAllLines(env))
                {
                    if (baris.StartsWith("SYNC_API_SECRET=", StringComparison.OrdinalIgnoreCase))
                    {
                        cfg.ApiSecret = baris.Substring("SYNC_API_SECRET=".Length).Trim().Trim('"', '\'');
                    }
                    else if (baris.StartsWith("SYNC_REMOTE_URL=", StringComparison.OrdinalIgnoreCase))
                    {
                        string url = baris.Substring("SYNC_REMOTE_URL=".Length).Trim().Trim('"', '\'');
                        if (url.Length > 0) cfg.RemoteUrl = url;
                    }
                }
                if (cfg.ApiSecret.Length > 0) cfg.Save(settingsPath);
            }
            catch { }
        }

        private static void TerapkanJadwal()
        {
            timer.Stop();
            int menit = Math.Max(1, cfg.IntervalMinutes);
            timer.Interval = menit * 60 * 1000;
            timer.Start();
        }

        private static void BukaFolder()
        {
            try { Process.Start("explorer.exe", "\"" + cfg.TargetDir + "\""); }
            catch { }
        }

        private static void BukaPengaturan()
        {
            using (var form = new FormPengaturan(cfg))
            {
                if (form.ShowDialog() == DialogResult.OK)
                {
                    cfg = form.Hasil;
                    cfg.Save(settingsPath);
                    TerapkanJadwal();
                }
            }
        }

        private static void Jalankan(bool manual)
        {
            if (running) return;
            string skrip = Path.Combine(installDir, "auto-backup.ps1");
            if (!File.Exists(skrip))
            {
                if (manual) MessageBox.Show("Skrip auto-backup.ps1 tidak ditemukan di " + installDir, "UTE Database Backup", MessageBoxButtons.OK, MessageBoxIcon.Error);
                return;
            }
            if (string.IsNullOrEmpty(cfg.ApiSecret))
            {
                if (manual) MessageBox.Show("API Secret belum terisi. Buka Pengaturan.", "UTE Database Backup", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                return;
            }

            running = true;
            try
            {
                string arg = "-NoProfile -ExecutionPolicy Bypass -File \"" + skrip + "\""
                    + " -TargetDir \"" + cfg.TargetDir + "\""
                    + " -KeepDays " + cfg.KeepDays
                    + " -RemoteUrl \"" + cfg.RemoteUrl + "\"";

                var psi = new ProcessStartInfo();
                psi.FileName = "powershell.exe";
                psi.Arguments = arg;
                // Jangan taruh secret di command line — terlihat di Task Manager.
                psi.EnvironmentVariables["BREM_BACKUP_SECRET"] = cfg.ApiSecret;
                psi.UseShellExecute = false;
                psi.CreateNoWindow = true;
                psi.RedirectStandardOutput = true;
                psi.RedirectStandardError = true;
                using (var proc = Process.Start(psi))
                {
                    string outp = proc.StandardOutput.ReadToEnd();
                    string err = proc.StandardError.ReadToEnd();
                    proc.WaitForExit(15 * 60 * 1000);
                    bool ok = proc.HasExited && proc.ExitCode == 0;
                    try
                    {
                        string log = "[" + DateTime.Now.ToString("s") + "] exit=" + (proc.HasExited ? proc.ExitCode.ToString() : "timeout")
                            + " out=" + outp.Replace("\r", " ").Replace("\n", " ")
                            + " err=" + err.Replace("\r", " ").Replace("\n", " ") + Environment.NewLine;
                        File.AppendAllText(Path.Combine(installDir, "tray.log"), log, Encoding.UTF8);
                    }
                    catch { }
                    string ringkas = ok ? "Backup tersimpan di " + cfg.TargetDir : (err.Length > 0 ? err.Substring(0, Math.Min(160, err.Length)) : "Gagal");
                    tray.ShowBalloonTip(6000, ok ? "UTE Database Backup — Berhasil" : "UTE Database Backup — Gagal", ringkas, ok ? ToolTipIcon.Info : ToolTipIcon.Warning);
                    if (manual && !ok) MessageBox.Show(ringkas, "UTE Database Backup", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                }
            }
            catch (Exception ex)
            {
                if (manual) MessageBox.Show(ex.Message, "UTE Database Backup", MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
            finally { running = false; }
        }
    }

    internal class FormPengaturan : Form
    {
        private NumericUpDown numInterval;
        private ComboBox cmbSatuan;
        private CheckBox chkOnStart;
        private CheckBox chkOnExit;
        private TextBox txtTarget;
        private NumericUpDown numKeep;
        private TextBox txtUrl;
        private TextBox txtNode;
        private TextBox txtSecret;
        public Pengaturan Hasil { get; private set; }

        public FormPengaturan(Pengaturan cfg)
        {
            Hasil = new Pengaturan();
            Text = "Pengaturan UTE Database Backup";
            Size = new Size(520, 480);
            StartPosition = FormStartPosition.CenterScreen;
            FormBorderStyle = FormBorderStyle.FixedDialog;
            MaximizeBox = false;
            MinimizeBox = false;

            int y = 20;
            Controls.Add(LabelTeks("Jadwal otomatis:", 20, ref y));
            int menit = Math.Max(1, cfg.IntervalMinutes);
            numInterval = new NumericUpDown { Minimum = 1, Maximum = 10080, Value = menit >= 60 && menit % 60 == 0 ? menit / 60 : menit, Location = new Point(20, y), Size = new Size(90, 25) };
            cmbSatuan = new ComboBox { DropDownStyle = ComboBoxStyle.DropDownList, Location = new Point(120, y), Size = new Size(90, 25) };
            cmbSatuan.Items.AddRange(new object[] { "Menit", "Jam" });
            cmbSatuan.SelectedItem = (menit >= 60 && menit % 60 == 0) ? "Jam" : "Menit";
            Controls.Add(numInterval); Controls.Add(cmbSatuan);
            y += 35;

            chkOnStart = new CheckBox { Text = "Jalankan sekali saat aplikasi dibuka", Checked = cfg.RunOnStart, Location = new Point(20, y), Size = new Size(440, 24) };
            y += 28;
            chkOnExit = new CheckBox { Text = "Jalankan sekali saat aplikasi ditutup", Checked = cfg.RunOnExit, Location = new Point(20, y), Size = new Size(440, 24) };
            Controls.Add(chkOnStart); Controls.Add(chkOnExit);
            y += 36;

            Controls.Add(LabelTeks("Folder penyimpanan:", 20, ref y));
            txtTarget = new TextBox { Text = cfg.TargetDir, Location = new Point(20, y), Size = new Size(390, 25) };
            var btnFolder = new Button { Text = "...", Location = new Point(420, y - 2), Size = new Size(40, 28) };
            btnFolder.Click += (s, e) => { using (var d = new FolderBrowserDialog()) { if (d.ShowDialog() == DialogResult.OK) txtTarget.Text = d.SelectedPath; } };
            Controls.Add(txtTarget); Controls.Add(btnFolder);
            y += 34;

            Controls.Add(LabelTeks("Simpan backup selama (hari):", 20, ref y));
            numKeep = new NumericUpDown { Minimum = 1, Maximum = 365, Value = Math.Max(1, cfg.KeepDays), Location = new Point(20, y), Size = new Size(90, 25) };
            Controls.Add(numKeep);
            y += 34;

            Controls.Add(LabelTeks("URL cloud:", 20, ref y));
            txtUrl = new TextBox { Text = cfg.RemoteUrl, Location = new Point(20, y), Size = new Size(460, 25) };
            Controls.Add(txtUrl);
            y += 32;

            Controls.Add(LabelTeks("Node ID:", 20, ref y));
            txtNode = new TextBox { Text = cfg.NodeId, Location = new Point(20, y), Size = new Size(220, 25) };
            Controls.Add(txtNode);
            y += 32;

            Controls.Add(LabelTeks("API Secret sync:", 20, ref y));
            txtSecret = new TextBox { Text = cfg.ApiSecret, UseSystemPasswordChar = true, Location = new Point(20, y), Size = new Size(460, 25) };
            Controls.Add(txtSecret);
            y += 40;

            var batal = new Button { Text = "Batal", DialogResult = DialogResult.Cancel, Location = new Point(300, y), Size = new Size(90, 34) };
            var simpan = new Button { Text = "Simpan", DialogResult = DialogResult.OK, Location = new Point(400, y), Size = new Size(90, 34) };
            simpan.Click += SimpanKlik;
            Controls.Add(batal); Controls.Add(simpan);
            CancelButton = batal; AcceptButton = simpan;
        }

        private Label LabelTeks(string teks, int x, ref int y)
        {
            var l = new Label { Text = teks, Location = new Point(x, y), Size = new Size(460, 18), Font = new Font(Font, FontStyle.Bold) };
            y += 20;
            return l;
        }

        private void SimpanKlik(object sender, EventArgs e)
        {
            if (string.IsNullOrWhiteSpace(txtUrl.Text) || string.IsNullOrWhiteSpace(txtSecret.Text))
            {
                MessageBox.Show("URL cloud dan API Secret wajib diisi.", "Pengaturan Backup", MessageBoxButtons.OK, MessageBoxIcon.Warning);
                DialogResult = DialogResult.None;
                return;
            }
            int satuan = cmbSatuan.SelectedItem.ToString() == "Jam" ? 60 : 1;
            Hasil.IntervalMinutes = Math.Max(1, (int)numInterval.Value * satuan);
            Hasil.RunOnStart = chkOnStart.Checked;
            Hasil.RunOnExit = chkOnExit.Checked;
            Hasil.TargetDir = txtTarget.Text.Trim();
            Hasil.KeepDays = (int)numKeep.Value;
            Hasil.RemoteUrl = txtUrl.Text.Trim();
            Hasil.NodeId = txtNode.Text.Trim();
            Hasil.ApiSecret = txtSecret.Text.Trim();
        }
    }
}
