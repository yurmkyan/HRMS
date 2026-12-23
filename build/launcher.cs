using System;
using System.Diagnostics;
using System.Drawing;
using System.Drawing.Drawing2D;
using System.IO;
using System.IO.Compression;
using System.Net;
using System.Net.Sockets;
using System.Reflection;
using System.Runtime.InteropServices;
using System.Threading;
using System.Windows.Forms;

static class Program
{
    const string Version = "1.1.3";

    static SynchronizationContext ui;
    static NotifyIcon tray;
    static IntPtr trayIconHandle;
    static JobObject job;
    static Process php;
    static Process window;
    static string url;
    static string dataDir = "";
    static bool shuttingDown;

    [STAThread]
    static int Main()
    {
        bool createdNew;
        using (var mutex = new Mutex(true, "HRMSPortable.SingleInstance", out createdNew))
        {
            if (!createdNew)
            {
                MessageBox.Show("HRMS уже запущен — значок находится в трее (возле часов).",
                    "HRMS", MessageBoxButtons.OK, MessageBoxIcon.Information);
                return 0;
            }

            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            ui = new WindowsFormsSynchronizationContext();
            SynchronizationContext.SetSynchronizationContext(ui);

            try
            {
                Start();
            }
            catch (Exception ex)
            {
                MessageBox.Show("Не удалось запустить HRMS:\n" + ex.Message
                    + "\n\nЖурнал: " + Path.Combine(dataDir, "php_error.log"),
                    "HRMS", MessageBoxButtons.OK, MessageBoxIcon.Error);
                Shutdown();
                return 1;
            }

            Application.Run();
            Shutdown();
            return 0;
        }
    }

    static void Start()
    {
        string root = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "HRMSPortable");
        string appRoot = Path.Combine(root, "v" + Version);
        dataDir = Path.Combine(root, "data");
        Directory.CreateDirectory(dataDir);

        Extract(appRoot);

        string phpDir = Path.Combine(appRoot, "php");
        string appDir = Path.Combine(appRoot, "app");
        int port = FindFreePort(8090);
        url = "http://127.0.0.1:" + port + "/";

        var psi = new ProcessStartInfo
        {
            FileName = Path.Combine(phpDir, "php.exe"),
            Arguments = "-c \"" + Path.Combine(phpDir, "php.ini") + "\""
                + " -d extension_dir=\"" + Path.Combine(phpDir, "ext") + "\""
                + " -d curl.cainfo=\"" + Path.Combine(phpDir, "cacert.pem") + "\""
                + " -d openssl.cafile=\"" + Path.Combine(phpDir, "cacert.pem") + "\""
                + " -d error_log=\"" + Path.Combine(dataDir, "php_error.log") + "\""
                + " -S 127.0.0.1:" + port
                + " -t \"" + appDir + "\" \"" + Path.Combine(appDir, "router.php") + "\"",
            WorkingDirectory = appDir,
            UseShellExecute = false,
            CreateNoWindow = true,
        };
        psi.EnvironmentVariables["HRMS_PORTABLE"] = "1";
        psi.EnvironmentVariables["HRMS_DB_DRIVER"] = "sqlite";
        psi.EnvironmentVariables["HRMS_SQLITE_PATH"] = Path.Combine(dataDir, "hrms.sqlite");
        psi.EnvironmentVariables["HRMS_DEBUG"] = "0";

        job = new JobObject();
        php = Process.Start(psi);
        job.Assign(php);

        bool ready = false;
        for (int i = 0; i < 80; i++)
        {
            Thread.Sleep(250);
            if (php.HasExited) break;
            try
            {
                var req = (HttpWebRequest)WebRequest.Create(url + "login.php");
                req.Timeout = 1000;
                using (req.GetResponse()) { ready = true; break; }
            }
            catch { }
        }
        if (!ready) throw new Exception("локальный сервер не запустился.");

        SetupTray();
        OpenWindow();
    }

    static void SetupTray()
    {
        var menu = new ContextMenuStrip();
        menu.Items.Add("Открыть HRMS", null, (s, e) => OpenWindow());
        menu.Items.Add(new ToolStripSeparator());
        menu.Items.Add("Выход", null, (s, e) => ui.Post(_ => Shutdown(), null));

        trayIconHandle = MakeIconHandle();
        tray = new NotifyIcon
        {
            Icon = Icon.FromHandle(trayIconHandle),
            Text = "HRMS — работает",
            ContextMenuStrip = menu,
            Visible = true,
        };
        tray.DoubleClick += (s, e) => OpenWindow();
    }

    static IntPtr MakeIconHandle()
    {
        using (var bmp = new Bitmap(32, 32))
        {
            using (var g = Graphics.FromImage(bmp))
            {
                g.SmoothingMode = SmoothingMode.AntiAlias;
                g.Clear(Color.Transparent);
                using (var bg = new SolidBrush(Color.FromArgb(37, 99, 235)))
                using (var path = RoundedRect(new Rectangle(0, 0, 31, 31), 7))
                    g.FillPath(bg, path);
                using (var f = new Font("Segoe UI", 15f, FontStyle.Bold))
                using (var sf = new StringFormat { Alignment = StringAlignment.Center, LineAlignment = StringAlignment.Center })
                    g.DrawString("H", f, Brushes.White, new RectangleF(0, 1, 32, 32), sf);
            }
            return bmp.GetHicon();
        }
    }

    static GraphicsPath RoundedRect(Rectangle r, int radius)
    {
        var p = new GraphicsPath();
        int d = radius * 2;
        p.AddArc(r.X, r.Y, d, d, 180, 90);
        p.AddArc(r.Right - d, r.Y, d, d, 270, 90);
        p.AddArc(r.Right - d, r.Bottom - d, d, d, 0, 90);
        p.AddArc(r.X, r.Bottom - d, d, d, 90, 90);
        p.CloseFigure();
        return p;
    }

    static void OpenWindow()
    {
        if (window != null && !window.HasExited) return;

        string edge = FindEdge();
        if (edge != null)
        {
            var psi = new ProcessStartInfo
            {
                FileName = edge,
                Arguments = "--app=" + url
                    + " --user-data-dir=\"" + Path.Combine(dataDir, "edge-profile") + "\""
                    + " --no-first-run --no-default-browser-check"
                    + " --window-size=1400,900",
                UseShellExecute = false,
            };
            window = Process.Start(psi);
            window.EnableRaisingEvents = true;
            window.Exited += (s, e) =>
            {
                if (!shuttingDown) ui.Post(_ => Shutdown(), null);
            };
            try { job.Assign(window); } catch { }
        }
        else
        {
            try { Process.Start(new ProcessStartInfo(url) { UseShellExecute = true }); }
            catch { MessageBox.Show("Откройте в браузере: " + url, "HRMS"); }
        }
    }

    static string FindEdge()
    {
        string[] candidates =
        {
            Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.ProgramFilesX86), @"Microsoft\Edge\Application\msedge.exe"),
            Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.ProgramFiles), @"Microsoft\Edge\Application\msedge.exe"),
        };
        foreach (string p in candidates) if (File.Exists(p)) return p;
        return null;
    }

    static void Shutdown()
    {
        if (shuttingDown) return;
        shuttingDown = true;
        if (tray != null) { tray.Visible = false; tray.Dispose(); tray = null; }
        if (trayIconHandle != IntPtr.Zero) { DestroyIcon(trayIconHandle); trayIconHandle = IntPtr.Zero; }
        TryKill(window);
        TryKill(php);
        if (job != null) { job.Dispose(); job = null; }
        Application.Exit();
    }

    static void TryKill(Process p)
    {
        try { if (p != null && !p.HasExited) { p.Kill(); p.WaitForExit(3000); } } catch { }
    }

    static int FindFreePort(int preferred)
    {
        try
        {
            var l = new TcpListener(IPAddress.Loopback, preferred);
            l.Start(); l.Stop();
            return preferred;
        }
        catch { }
        var l2 = new TcpListener(IPAddress.Loopback, 0);
        l2.Start();
        int port = ((IPEndPoint)l2.LocalEndpoint).Port;
        l2.Stop();
        return port;
    }

    static void Extract(string appRoot)
    {
        string marker = Path.Combine(appRoot, "VERSION");
        if (File.Exists(marker) && File.ReadAllText(marker).Trim() == Version) return;

        if (Directory.Exists(appRoot)) Directory.Delete(appRoot, true);
        Directory.CreateDirectory(appRoot);

        using (var s = Assembly.GetExecutingAssembly().GetManifestResourceStream("HRMS.payload.zip"))
        using (var zip = new ZipArchive(s, ZipArchiveMode.Read))
        {
            string fullRoot = Path.GetFullPath(appRoot) + Path.DirectorySeparatorChar;
            foreach (var entry in zip.Entries)
            {
                string dest = Path.GetFullPath(Path.Combine(appRoot, entry.FullName.Replace('/', Path.DirectorySeparatorChar)));
                if (!dest.StartsWith(fullRoot, StringComparison.OrdinalIgnoreCase)) continue;
                if (string.IsNullOrEmpty(entry.Name)) { Directory.CreateDirectory(dest); continue; }
                Directory.CreateDirectory(Path.GetDirectoryName(dest));
                using (var es = entry.Open())
                using (var fs = File.Create(dest))
                    es.CopyTo(fs);
            }
        }
        File.WriteAllText(marker, Version);
    }

    [DllImport("user32.dll")] static extern bool DestroyIcon(IntPtr hIcon);

    sealed class JobObject : IDisposable
    {
        IntPtr handle;
        public JobObject()
        {
            handle = CreateJobObject(IntPtr.Zero, null);
            var info = new JOBOBJECT_BASIC_LIMIT_INFORMATION { LimitFlags = 0x2000 /* KILL_ON_JOB_CLOSE */ };
            var ext = new JOBOBJECT_EXTENDED_LIMIT_INFORMATION { BasicLimitInformation = info };
            int len = Marshal.SizeOf(typeof(JOBOBJECT_EXTENDED_LIMIT_INFORMATION));
            IntPtr ptr = Marshal.AllocHGlobal(len);
            Marshal.StructureToPtr(ext, ptr, false);
            SetInformationJobObject(handle, JobObjectExtendedLimitInformation, ptr, (uint)len);
            Marshal.FreeHGlobal(ptr);
        }
        public void Assign(Process p) { AssignProcessToJobObject(handle, p.Handle); }
        public void Dispose() { if (handle != IntPtr.Zero) { CloseHandle(handle); handle = IntPtr.Zero; } }

        const int JobObjectExtendedLimitInformation = 9;
        [StructLayout(LayoutKind.Sequential)]
        struct JOBOBJECT_BASIC_LIMIT_INFORMATION { public long PerProcessUserTimeLimit; public long PerJobUserTimeLimit; public uint LimitFlags; public UIntPtr MinimumWorkingSetSize; public UIntPtr MaximumWorkingSetSize; public uint ActiveProcessLimit; public long Affinity; public uint PriorityClass; public uint SchedulingClass; }
        [StructLayout(LayoutKind.Sequential)]
        struct IO_COUNTERS { public ulong ReadOperationCount; public ulong WriteOperationCount; public ulong OtherOperationCount; public ulong ReadTransferCount; public ulong WriteTransferCount; public ulong OtherTransferCount; }
        [StructLayout(LayoutKind.Sequential)]
        struct JOBOBJECT_EXTENDED_LIMIT_INFORMATION { public JOBOBJECT_BASIC_LIMIT_INFORMATION BasicLimitInformation; public IO_COUNTERS IoInfo; public UIntPtr ProcessMemoryLimit; public UIntPtr JobMemoryLimit; public UIntPtr PeakProcessMemoryUsed; public UIntPtr PeakJobMemoryUsed; }
        [DllImport("kernel32.dll", CharSet = CharSet.Unicode)] static extern IntPtr CreateJobObject(IntPtr a, string name);
        [DllImport("kernel32.dll")] static extern bool SetInformationJobObject(IntPtr h, int infoType, IntPtr info, uint len);
        [DllImport("kernel32.dll")] static extern bool AssignProcessToJobObject(IntPtr job, IntPtr process);
        [DllImport("kernel32.dll")] static extern bool CloseHandle(IntPtr h);
    }
}