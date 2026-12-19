// Phase-1 exercise solution: validate an Iranian mobile number
public class PhoneValidator {

    // returns the normalized number, or null when invalid (ugly! -> motivates Optional in phase 4)
    public static String normalize(String raw) {
        if (raw == null) return null;
        String s = raw.trim().replace("+98", "0").replace(" ", "");
        if (s.length() != 11) return null;
        if (!s.startsWith("09")) return null;
        for (char c : s.toCharArray()) {
            if (!Character.isDigit(c)) return null;
        }
        return s;
    }

    public static void main(String[] args) {
        System.out.println(normalize("+989121234567"));  // 09121234567
        System.out.println(normalize("0912abc3456"));    // null
        System.out.println(normalize(null));             // null
    }
}
