// ch05_struct.go — struct: literal، zero value، مقایسه، anonymous
package main

import "fmt"

type Task struct {
	ID    int
	Title string
	Done  bool
	Tags  []string // فیلد غیر comparable → کل struct با == قابل مقایسه نیست
}

type Point struct{ X, Y int } // همه فیلدها comparable

func main() {
	// سه شکل ساخت
	t1 := Task{ID: 1, Title: "یادگیری فصل ۵", Done: false} // با نام — توصیه‌شده
	var t2 Task                                            // zero value: {0, "", false, nil}
	t1.Done = true
	fmt.Println(t1, t2)

	// pointer به struct — dot خودکار dereference می‌شود
	p := &t1
	p.Title = "تغییر از طریق pointer"
	fmt.Println(t1.Title)

	// anonymous struct — برای دادهٔ موقت و JSON های local
	cfg := struct {
		Verbose bool
		Name    string
	}{Verbose: true, Name: "tool"}
	fmt.Println(cfg.Name, cfg.Verbose)

	// مقایسه: فقط struct های کاملاً comparable
	a, b := Point{1, 2}, Point{1, 2}
	fmt.Println("a == b:", a == b) // true — مقایسه فیلدبه‌فیلد

	// Task چون []string دارد با == قابل مقایسه نیست (خطای compile)
	// ابزار جایگزین برای تست: reflect.DeepEqual
	t3 := Task{ID: 1, Title: "x"}
	fmt.Printf("%+v\n", t3) // %+v نام فیلدها را هم چاپ می‌کند — عالی برای دیباگ
}
