using System;
using System.Diagnostics;
using System.IO;

class ResetLauncher
{
    static int Main()
    {
        int status = 1;
        try
        {
            string tools = AppDomain.CurrentDomain.BaseDirectory;
            string php = Path.Combine(Environment.GetEnvironmentVariable("XAMPP_HOME") ?? @"C:\xampp", @"php\php.exe");
            if (!File.Exists(php) || !File.Exists(Path.Combine(tools, "reset.php")))
                throw new FileNotFoundException("Run from the project's tools folder with XAMPP PHP installed.");
            var start = new ProcessStartInfo(php, "reset.php") {
                WorkingDirectory = tools, UseShellExecute = false
            };
            using (var process = Process.Start(start))
            {
                process.WaitForExit();
                status = process.ExitCode;
            }
        }
        catch (Exception error) { Console.Error.WriteLine(error.Message); }
        if (!Console.IsInputRedirected)
        {
            Console.WriteLine("Press Enter to close.");
            Console.ReadLine();
        }
        return status;
    }
}
