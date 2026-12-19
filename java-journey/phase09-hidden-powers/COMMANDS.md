# JDK diagnostic tools - hidden superpowers nobody teaches

```bash
javac ... && java ...
javap -c framework.MiniRouter      # see the BYTECODE of your class
javap -v framework.MiniRouter      # constant pool, flags, everything

jps -l              # which JVM processes are running right now
jinfo <pid>         # JVM flags of a running process
jstack <pid>        # thread dump - the go-to tool for debugging deadlocks
jmap -histo <pid>   # which objects are eating the memory
jstat -gc <pid> 1s  # live GC statistics every second

java -Xlog:gc* jvm.GcPlay         # watch the garbage collector live
java -XX:+UseG1GC jvm.GcPlay      # the modern default GC
java -XX:+UseSerialGC jvm.GcPlay  # compare!
```

Use these on your running ChatServer from phase 07 and watch its threads.
