// ---------------- Config (#9) + Env (#10) ----------------
// خواندن env.txt (مثل .env) و تنظیمات پیش‌فرض — بدون وابستگی خارجی

package minifw;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.HashMap;
import java.util.Map;

public class Config {
    private final Map<String, String> env = new HashMap<>();

    /** بارگذاری فایل env (هر خط: KEY=VALUE) */
    public Config loadEnv(String file) {
        Path p = Path.of(file);
        if (Files.exists(p)) {
            try {
                for (String line : Files.readAllLines(p)) {
                    String trimmed = line.trim();
                    if (trimmed.isEmpty() || trimmed.startsWith("#")) continue;
                    int eq = trimmed.indexOf('=');
                    if (eq <= 0) continue;
                    env.put(trimmed.substring(0, eq).trim(), trimmed.substring(eq + 1).trim());
                }
            } catch (IOException e) {
                throw new RuntimeException("خطا در خواندن env: " + file, e);
            }
        }
        return this;
    }

    /** مقدار env یا پیش‌فرض */
    public String env(String key, String def) {
        return env.getOrDefault(key, def);
    }

    /** متغیرهای محیطی سیستم اولویت دارند، بعد فایل env، بعد پیش‌فرض */
    public String envOrSystem(String key, String def) {
        String sys = System.getenv(key);
        if (sys != null && !sys.isBlank()) return sys;
        return env(key, def);
    }
}
