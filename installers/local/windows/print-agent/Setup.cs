using System;
using System.Diagnostics;
using System.IO;
using System.Reflection;

namespace Bremspace.PrintAgent.Setup
{
    internal static class SetupProgram
    {
        [STAThread]
        private static void Main()
        {
            string temp = Path.Combine(Path.GetTempPath(), "BremspacePrintAgentSetup_" + Guid.NewGuid().ToString("N"));
            Directory.CreateDirectory(temp);

            Extract("BremspacePrintAgent.exe", Path.Combine(temp, "BremspacePrintAgent.exe"));
            Extract("install.ps1", Path.Combine(temp, "install.ps1"));
            Extract("uninstall.ps1", Path.Combine(temp, "uninstall.ps1"));

            ProcessStartInfo psi = new ProcessStartInfo();
            psi.FileName = "powershell.exe";
            psi.Arguments = "-NoProfile -ExecutionPolicy Bypass -File \"" + Path.Combine(temp, "install.ps1") + "\"";
            psi.UseShellExecute = false;
            psi.CreateNoWindow = true;
            psi.WorkingDirectory = temp;
            using (Process process = Process.Start(psi))
            {
                if (process != null) process.WaitForExit();
            }

            try { Directory.Delete(temp, true); } catch (Exception) { }
        }

        private static void Extract(string resourceName, string target)
        {
            Assembly assembly = Assembly.GetExecutingAssembly();
            using (Stream stream = assembly.GetManifestResourceStream(resourceName))
            {
                if (stream == null) throw new Exception("Resource tidak ditemukan: " + resourceName);
                using (FileStream file = new FileStream(target, FileMode.Create, FileAccess.Write))
                {
                    byte[] buffer = new byte[8192];
                    int read;
                    while ((read = stream.Read(buffer, 0, buffer.Length)) > 0)
                    {
                        file.Write(buffer, 0, read);
                    }
                }
            }
        }
    }
}
