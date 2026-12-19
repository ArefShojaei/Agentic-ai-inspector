package framework;

import java.lang.annotation.*;

@Retention(RetentionPolicy.RUNTIME)   // readable at runtime - the key to the whole trick!
@Target(ElementType.METHOD)
public @interface Route {
    String path();
    String method() default "GET";
}
