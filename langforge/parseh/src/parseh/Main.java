package parseh;

import java.nio.file.Files;
import java.nio.file.Path;
import java.util.List;

/**
 * نقطهٔ ورود زبان پارسه.
 *
 * استفاده:
 *   java parseh.Main run file.parseh          کامپایل + اجرا
 *   java parseh.Main dis file.parseh           کامپایل + نمایش بایت‌کد
 *
 * جریان کامل:
 *   source → Lexer → Parser(AST) → Compiler(bytecode) → VM(execution)
 */
public class Main {

    public static void main(String[] args) {
        if (args.length < 2) {
            System.err.println("استفاده: java parseh.Main (run|dis) <file.parseh>");
            System.exit(2);
        }
        String mode = args[0];
        String path = args[1];

        try {
            String src = Files.readString(Path.of(path));
            List<Lexer.Tok> toks = new Lexer(src).tokenize();
            Ast.Program ast = new Parser(toks).parse();
            Compiler compiler = new Compiler();
            Bytecode.Program prog = compiler.compileProgram(ast);

            switch (mode) {
                case "dis" -> System.out.println(prog.disassemble());
                case "run" -> new VM(prog).run();
                default -> {
                    System.err.println("حالت ناشناخته: " + mode);
                    System.exit(2);
                }
            }
        } catch (Compiler.CompileException e) {
            System.err.println("خطا: " + e.getMessage());
            System.exit(1);
        } catch (RuntimeException e) {
            // پیام خطاهای خودمان تمیز، بقیه با stacktrace برای دیباگ
            if (e.getMessage() != null && e.getMessage().startsWith("[")) {
                System.err.println("خطا: " + e.getMessage());
                System.exit(1);
            }
            System.err.println("خطای داخلی: " + e);
            e.printStackTrace(System.err);
            System.exit(1);
        } catch (Exception e) {
            System.err.println("خطا: " + e.getMessage());
            System.exit(1);
        }
    }
}
