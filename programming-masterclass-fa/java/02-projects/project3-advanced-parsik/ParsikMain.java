// ParsikMain.java — نقطه‌ی ورود: اجرای فایل .parsik یا REPL با history
// javac -encoding UTF-8 *.java
// java -Dfile.encoding=UTF-8 ParsikMain examples/hello.parsik
// java -Dfile.encoding=UTF-8 ParsikMain        ← REPL
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.List;
import java.util.Scanner;

public class ParsikMain {

    public static void main(String[] args) {
        if (args.length > 0) {
            runFile(Path.of(args[0]));
        } else {
            runRepl();
        }
    }

    // ─────────── اجرای فایل ───────────

    static void runFile(Path path) {
        String source;
        try {
            source = Files.readString(path, StandardCharsets.UTF_8);
        } catch (IOException e) {
            System.err.println("خطا در خواندن فایل: " + e.getMessage());
            System.exit(66);
            return;
        }
        run(source, path.toString());
    }

    /** اجرای کامل: lex → parse → interpret با گزارش خطای دقیق */
    static void run(String source, String context) {
        try {
            List<Token> tokens = new Lexer(source).tokenize();
            List<Ast.Stmt> program = new Parser(tokens).parseProgram();
            new Interpreter().run(program);
        } catch (LexError e) {
            System.err.println("[" + context + "] خطای واژه‌ای: " + e.getMessage());
            System.exit(65);
        } catch (ParseError e) {
            System.err.println("[" + context + "] خطای نحوی: " + e.getMessage());
            System.exit(65);
        } catch (ParsikRuntimeError e) {
            System.err.println("[" + context + "] خطای زمان اجرا: " + e.getMessage());
            System.exit(70);
        }
    }

    // ─────────── REPL ───────────

    static final List<String> history = new ArrayList<>();

    static void runRepl() {
        System.out.println("پارسیک REPL — مفسر زبان اسکریپتی فارسی (نسخه ۱.۰)");
        System.out.println("فرمان‌ها: :history تاریخچه | :quit خروج");
        System.out.println("مثال: print(\"سلام\")");

        Interpreter interpreter = new Interpreter();
        Scanner in = new Scanner(System.in, StandardCharsets.UTF_8);
        // محیط جهانی مشترک بین خط‌ها — تا تعریف‌ها باقی بمانند
        while (true) {
            System.out.print("پارسیک> ");
            if (!in.hasNextLine()) break;
            String line = in.nextLine().strip();
            if (line.isEmpty()) continue;
            if (line.equals(":quit") || line.equals(":q")) break;
            if (line.equals(":history")) {
                for (int i = 0; i < history.size(); i++)
                    System.out.printf("  %d) %s%n", i + 1, history.get(i));
                continue;
            }
            history.add(line);
            // رفاقت‌نامه با کاربر: اگر ; فراموش شده خودمان اضافه می‌کنیم
            if (!line.endsWith(";") && !line.endsWith("}")) line = line + ";";

            try {
                List<Token> tokens = new Lexer(line).tokenize();
                List<Ast.Stmt> program = new Parser(tokens).parseProgram();
                // در REPL هر خط را با interpreter مشترک اجرا می‌کنیم
                for (Ast.Stmt s : program) {
                    if (s instanceof AstStmt.ExprStmt es) {
                        if (es.expr() instanceof AstExpr.Literal lit && lit.value() == null) continue;
                        // عبارت خالی مقدارش چاپ می‌شود — مثل Python REPL
                        Object value = interpreter.evaluate(es.expr());
                        System.out.println("= " + Interpreter.stringify(value));
                    } else {
                        interpreter.execute(s);
                    }
                }
            } catch (LexError | ParseError e) {
                System.out.println("خطا: " + e.getMessage());
            } catch (ParsikRuntimeError e) {
                System.out.println("خطا: " + e.getMessage());
            } catch (ReturnSignal ignored) {
                // return در سطح REPL بی‌معناست — نادیده می‌گیریم
            }
        }
        System.out.println("خداحافظ! 🌱");
    }
}
