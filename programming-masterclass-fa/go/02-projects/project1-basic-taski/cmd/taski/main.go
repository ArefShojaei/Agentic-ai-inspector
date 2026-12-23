// taski — مدیر تسک شخصی در ترمینال
// فقط standard library: flag, encoding/json, fmt
package main

import (
	"flag"
	"fmt"
	"os"
	"strings"

	"taski/internal/store"
	"taski/internal/task"
)

// رنگ‌های ANSI — فقط وقتی خروجی ترمینال است رنگ می‌زنیم
const (
	reset  = "\033[0m"
	red    = "\033[31m"
	green  = "\033[32m"
	yellow = "\033[33m"
	blue   = "\033[34m"
	gray   = "\033[90m"
	bold   = "\033[1m"
)

func colorize(c, s string) string {
	return c + s + reset
}

// dataFile مسیر فایل داده؛ با env قابل override است (برای تست)
func dataFile() string {
	if p := os.Getenv("TASKI_FILE"); p != "" {
		return p
	}
	home, err := os.UserHomeDir()
	if err != nil {
		return "tasks.json"
	}
	return home + "/.taski.json"
}

func main() {
	// subcommand style: taski <command> [args]
	flag.Usage = usage
	if len(os.Args) < 2 {
		usage()
		os.Exit(2)
	}

	st := store.New(dataFile())
	// Load اول از همه؛ اگر فایل خراب است پیام روشن بده و ادامه نده
	if err := st.Load(); err != nil {
		die(err)
	}

	cmd := os.Args[1]
	args := os.Args[2:]

	switch cmd {
	case "add":
		cmdAdd(st, args)
	case "list", "ls":
		cmdList(st, args)
	case "done":
		cmdDone(st, args)
	case "del", "rm":
		cmdDel(st, args)
	case "search", "s":
		cmdSearch(st, args)
	case "stats":
		cmdStats(st)
	case "help", "-h", "--help":
		usage()
	default:
		fmt.Fprintf(os.Stderr, "فرمان ناشناخته: %q\n\n", cmd)
		usage()
		os.Exit(2)
	}
}

// ---- add ------------------------------------------------------------------

func cmdAdd(st *store.Store, args []string) {
	fs := flag.NewFlagSet("add", flag.ExitOnError)
	p := fs.Int("p", 3, "اولویت ۱(فوری)..۵(کم)")
	tags := fs.String("tags", "", "تگ‌ها با کاما: go,learning")
	// پرچم‌ها ممکن است قبل یا بعد از متن بیایند؛ reorderFlags آن‌ها را جلو می‌آورد
	fs.Parse(reorderFlags(args))

	title := strings.Join(fs.Args(), " ")
	t, err := st.Add(title, *p, splitTags(*tags))
	if err != nil {
		die(err)
	}
	if err := st.Save(); err != nil {
		die(err)
	}
	fmt.Printf("%s تسک #%d ساخته شد: %s\n", colorize(green, "✓"), t.ID, t.Title)
}

// ---- list -----------------------------------------------------------------

func cmdList(st *store.Store, args []string) {
	fs := flag.NewFlagSet("list", flag.ExitOnError)
	all := fs.Bool("a", false, "نمایش انجام‌شده‌ها و بایگانی هم")
	tag := fs.String("tag", "", "فیلتر بر اساس تگ")
	fs.Parse(args)

	items := st.List(*all, *tag)
	if len(items) == 0 {
		fmt.Println("چیزی برای نمایش نیست — با «taski add <متن>» شروع کن")
		return
	}
	printTable(items)
	total, done := st.Stats()
	fmt.Printf("\n%s %d/%d انجام‌شده\n", colorize(gray, "خلاصه:"), done, total)
}

// ---- done -----------------------------------------------------------------

func cmdDone(st *store.Store, args []string) {
	if len(args) != 1 {
		die(fmt.Errorf("استفاده: taski done <id>"))
	}
	id, err := store.ParseID(args[0])
	if err != nil {
		die(err)
	}
	t, err := st.Mark(id, task.Done)
	if err != nil {
		die(err)
	}
	if err := st.Save(); err != nil {
		die(err)
	}
	fmt.Printf("%s #%d انجام شد: %s\n", colorize(green, "✓"), t.ID, t.Title)
}

// ---- del ------------------------------------------------------------------

func cmdDel(st *store.Store, args []string) {
	if len(args) != 1 {
		die(fmt.Errorf("استفاده: taski del <id>"))
	}
	id, err := store.ParseID(args[0])
	if err != nil {
		die(err)
	}
	t, err := st.Delete(id)
	if err != nil {
		die(err)
	}
	if err := st.Save(); err != nil {
		die(err)
	}
	fmt.Printf("%s #%d حذف شد: %s\n", colorize(yellow, "⚠"), t.ID, t.Title)
}

// ---- search ---------------------------------------------------------------

func cmdSearch(st *store.Store, args []string) {
	if len(args) == 0 {
		die(fmt.Errorf("استفاده: taski search <متن>"))
	}
	items := st.Search(strings.Join(args, " "))
	if len(items) == 0 {
		fmt.Println("نتیجه‌ای پیدا نشد")
		return
	}
	printTable(items)
}

// ---- stats ----------------------------------------------------------------

func cmdStats(st *store.Store) {
	total, done := st.Stats()
	barLen := 20
	ratio := 0.0
	if total > 0 {
		ratio = float64(done) / float64(total)
	}
	filled := int(ratio * float64(barLen))
	bar := colorize(green, strings.Repeat("█", filled)) + colorize(gray, strings.Repeat("░", barLen-filled))
	fmt.Printf("پیشرفت: %s %.0f%%  (%d از %d)\n", bar, ratio*100, done, total)
}

// ---- helpers --------------------------------------------------------------

// printTable جدول ترمینالی دست‌ساز — fmt با عرض ثابت
func printTable(items []task.Task) {
	fmt.Printf("%s %4s  %-6s %-8s %s\n",
		colorize(bold, "ID"), "", "وضعیت", "اولویت", "عنوان")
	fmt.Println(strings.Repeat("─", 52))
	for _, t := range items {
		status := statusColored(t.Status)
		pri := priorityColored(t.Priority)
		tags := ""
		if len(t.Tags) > 0 {
			tags = colorize(blue, " ["+strings.Join(t.Tags, ",")+"]")
		}
		title := t.Title
		if t.Status == task.Done {
			title = colorize(gray, title)
		}
		fmt.Printf("%4d  %-6s %-8s %s%s\n", t.ID, status, pri, title, tags)
	}
}

func statusColored(s task.Status) string {
	switch s {
	case task.Done:
		return colorize(green, "انجام")
	case task.Doing:
		return colorize(yellow, "درحال")
	case task.Archived:
		return colorize(gray, "بایگانی")
	default:
		return colorize(blue, "باز")
	}
}

func priorityColored(p int) string {
	switch {
	case p <= 1:
		return colorize(red, fmt.Sprintf("P%d", p))
	case p <= 3:
		return colorize(yellow, fmt.Sprintf("P%d", p))
	default:
		return colorize(gray, fmt.Sprintf("P%d", p))
	}
}

// reorderFlags پرچم‌ها (و مقدارشان) را از وسط آرگومان‌ها جدا و به ابتدا می‌برد
// چون flag.Parse به اولین آرگومان غیر-flag می‌رسد و متوقف می‌شود؛
// این تابع اجازه می‌دهد: taski add "متن" -p 1 -tags "a,b"
func reorderFlags(args []string) []string {
	var flags, positional []string
	needValue := map[string]bool{"-p": true, "-tags": true, "-tag": true}
	for i := 0; i < len(args); i++ {
		a := args[i]
		if strings.HasPrefix(a, "-") && a != "-" {
			flags = append(flags, a)
			// پرچم‌های شناخته‌شدهٔ بدون «=» یک مقدار جدا می‌خواهند
			if needValue[a] && !strings.Contains(a, "=") && i+1 < len(args) {
				i++
				flags = append(flags, args[i])
			}
		} else {
			positional = append(positional, a)
		}
	}
	return append(flags, positional...)
}

func splitTags(s string) []string {
	if s == "" {
		return nil
	}
	parts := strings.Split(s, ",")
	out := make([]string, 0, len(parts))
	for _, p := range parts {
		p = strings.TrimSpace(p)
		if p != "" {
			out = append(out, p)
		}
	}
	return out
}

func die(err error) {
	fmt.Fprintln(os.Stderr, colorize(red, "خطا:"), err)
	os.Exit(1)
}

func usage() {
	fmt.Print(`taski — مدیر تسک شخصی

استفاده:
  taski add "عنوان تسک" [-p اولویت] [-tags "a,b"]
  taski list [-a] [-tag تگ]        فهرست (a=همه، از جمله انجام‌شده‌ها)
  taski done <id>                  علامت‌زدن به‌عنوان انجام‌شده
  taski del <id>                   حذف تسک
  taski search <متن>               جست‌وجو در عنوان و تگ‌ها
  taski stats                      نوار پیشرفت

مثال:
  taski add "یادگیری فصل concurrency" -p 1 -tags "go,آموزش"
  taski done 1
  taski list -a
`)
}
