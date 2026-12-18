// درس ۱۹: Service Container (#7) و DI (#8) — map[reflect.Type]any
// اجرا: go run examples/19_container.go
//
// Container جعبه‌ای است که سرویس‌ها را با «نوعشان» نگه می‌دارد؛
// resolving یعنی گرفتن نمونه بر اساس نوع. این همان DI ساده است.

package main

import (
	"fmt"
	"reflect"
)

// --- سرویس‌های نمونه (در پروژه: Config, Logger, Validator, ...) ---

type Config struct {
	AppName string
	Debug   bool
}

type Logger struct{ Prefix string }

func (l Logger) Info(msg string) { fmt.Println(l.Prefix, "INFO:", msg) }

type Validator struct {
	Rules map[string]bool // نام‌قانون → فعال؟
}

func (v Validator) Check(field string) bool { return v.Rules[field] }

// --- Container: map[reflect.Type]any ---

type Container struct {
	services  map[reflect.Type]any                  // نوع → نمونه
	factories map[reflect.Type]func(*Container) any // نوع → کارخانه (lazy)
}

func NewContainer() *Container {
	return &Container{
		services:  make(map[reflect.Type]any),
		factories: make(map[reflect.Type]func(*Container) any),
	}
}

// Instance: ثبت یک نمونه ساخته‌شده
func (c *Container) Instance(service any) {
	c.services[reflect.TypeOf(service)] = service
}

// SingletonFactory: ثبت کارخانه — دفعه اول که resolve شد ساخته و کش می‌شود
func (c *Container) SingletonFactory[T any](factory func(*Container) T) {
	var zero T
	t := reflect.TypeOf(zero)
	c.factories[t] = func(c *Container) any { return factory(c) }
}

// Resolve: نمونه نوع T را برگردان (generic — بدون type assertion در سمت فراخوان!)
func Resolve[T any](c *Container) (T, bool) {
	var zero T
	t := reflect.TypeOf(zero)
	if svc, ok := c.services[t]; ok {
		return svc.(T), true
	}
	if f, ok := c.factories[t]; ok {
		// از کارخانه بساز و به‌عنوان singleton کش کن
		instance := f(c)
		c.services[t] = instance
		return instance.(T), true
	}
	return zero, false
}

func main() {
	c := NewContainer()

	// ۱) ثبت مستقیم نمونه (مثل Config که موقع بوت ساخته می‌شود)
	c.Instance(Config{AppName: "MiniFW", Debug: true})

	// ۲) ثبت با کارخانه lazy + singleton — Logger به Config وابسته است (DI!)
	c.SingletonFactory(func(c *Container) Logger {
		cfg, _ := Resolve[Config](c)
		return Logger{Prefix: "[" + cfg.AppName + "]"}
	})

	// ۳) یک سرویس دیگر که به Logger وابسته است — نمودار وابستگی عمیق‌تر
	c.SingletonFactory(func(c *Container) Validator {
		return Validator{Rules: map[string]bool{"email": true, "title": true}}
	})

	// Resolve با generics — ساده و type-safe
	if cfg, ok := Resolve[Config](c); ok {
		fmt.Println("Config:", cfg.AppName, "| debug:", cfg.Debug)
	}
	if log, ok := Resolve[Logger](c); ok {
		log.Info("سرویس Logger ساخته شد (singleton)")
	}
	if v, ok := Resolve[Validator](c); ok {
		fmt.Println("قانون email فعال؟", v.Check("email"), "| قانون body؟", v.Check("body"))
	}

	// singleton بودن: دوباره resolve همان نمونه است — چون کارخانه فقط یک بار
	// اجرا می‌شود (بعد از ساخت، در services کش می‌شود)، شناسه Prefix یکی می‌ماند.
	l1, _ := Resolve[Logger](c)
	l2, _ := Resolve[Logger](c)
	fmt.Println("Logger singleton است؟", l1.Prefix == l2.Prefix) // true

	// سرویس ثبت‌نشده
	if _, ok := Resolve[int](c); !ok {
		fmt.Println("سرویس int ثبت نشده — resolve برگشت false")
	}
}
