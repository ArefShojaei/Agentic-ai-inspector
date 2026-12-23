// ch10_workers.go — الگوی worker pool: N کارگر، صف job، جمع‌آوری نتیجه
package main

import (
	"fmt"
	"sync"
)

type Job struct {
	ID  int
	URL string
}

type Result struct {
	Job  Job
	Body string
}

func fetch(j Job) Result { // شبیه‌سازی I/O سنگین
	return Result{Job: j, Body: fmt.Sprintf("محتوای %s (%d بایت)", j.URL, 100+j.ID)}
}

func main() {
	const numWorkers = 3

	jobs := make(chan Job)
	results := make(chan Result)

	// fan-out: چند کارگر از یک صف می‌خورند
	var wg sync.WaitGroup
	for w := 1; w <= numWorkers; w++ {
		wg.Add(1)
		go func(id int) {
			defer wg.Done()
			for j := range jobs { // هر job فقط توسط «یک» کارگر پردازش می‌شود
				r := fetch(j)
				r.Body = fmt.Sprintf("[w%d] %s", id, r.Body)
				results <- r
			}
		}(w)
	}

	// بستن results وقتی همهٔ کارگران تمام شدند — مالکیت کانال روشن است
	go func() {
		wg.Wait()
		close(results)
	}()

	// تولیدکنندهٔ job ها در goroutine جدا تا main بتواند مصرف کند
	go func() {
		for i := 1; i <= 7; i++ {
			jobs <- Job{ID: i, URL: fmt.Sprintf("/page/%d", i)}
		}
		close(jobs) // همان‌طور که کار همه تمام شد
	}()

	// fan-in: نتایج را جمع می‌کنیم
	n := 0
	for r := range results {
		n++
		fmt.Printf("%2d) %s\n", r.Job.ID, r.Body)
	}
	fmt.Println("همهٔ", n, "کار انجام شد")
}
