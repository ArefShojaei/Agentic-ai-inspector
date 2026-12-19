package sender;

// Run this 10 times - sometimes the number is WRONG! This is a real race condition.
// Fix it yourself with: synchronized, AtomicInteger, or a lock.
class BrokenCounter {
    static int counter = 0;
    public static void main(String[] args) throws Exception {
        Thread t1 = new Thread(() -> { for (int i = 0; i < 100_000; i++) counter++; });
        Thread t2 = new Thread(() -> { for (int i = 0; i < 100_000; i++) counter++; });
        t1.start(); t2.start(); t1.join(); t2.join();
        System.out.println("expected: 200000, actual: " + counter);
    }
}
