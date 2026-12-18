// Container (#7) + DI (#8): جعبه سرویس‌ها با map[reflect.Type]any —
// سرویس‌ها با «نوعشان» ثبت و با generic Resolve برداشته می‌شوند.
package core

import (
	"fmt"
	"reflect"
)

// Container: هسته‌ی تزریق وابستگی
type Container struct {
	instances map[reflect.Type]any
	factories map[reflect.Type]func(*Container) any
}

func NewContainer() *Container {
	return &Container{
		instances: make(map[reflect.Type]any),
		factories: make(map[reflect.Type]func(*Container) any),
	}
}

// typeOf: نوع T حتی وقتی T خودش interface است (reflect روی nil، nil می‌دهد)
func typeOf[T any]() reflect.Type {
	return reflect.TypeOf((*T)(nil)).Elem()
}

// Instance: ثبت نمونه آماده
func (c *Container) Instance(svc any) { c.instances[reflect.TypeOf(svc)] = svc }

// Singleton: ثبت کارخانه‌ی lazy — اولین Resolve می‌سازد و کش می‌کند
func Singleton[T any](c *Container, factory func(*Container) T) {
	c.factories[typeOf[T]()] = func(cc *Container) any { return factory(cc) }
}

// Resolve: نمونه‌ی نوع T (اگر نبود، از کارخانه می‌سازد)
func Resolve[T any](c *Container) T {
	t := typeOf[T]()
	if svc, ok := c.instances[t]; ok {
		return svc.(T)
	}
	if f, ok := c.factories[t]; ok {
		created := f(c)
		c.instances[t] = created
		return created.(T)
	}
	panic(fmt.Sprintf("سرویس %v در Container ثبت نشده است", t))
}

// Has: آیا سرویس ثبت شده؟
func Has[T any](c *Container) bool {
	t := typeOf[T]()
	_, iok := c.instances[t]
	_, fok := c.factories[t]
	return iok || fok
}
