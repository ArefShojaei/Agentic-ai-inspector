# MiniTelegram - the capstone project

Everything you learned converges here. No frameworks - pure Java.

```
final-project-minitelegram/
├── src/
│   ├── server/    Server.java, ConnectionManager.java        (phase 07)
│   ├── auth/      AuthService.java, TokenService.java, RateLimiter.java (02, 08)
│   ├── message/   Message.java (sealed), MessageStore.java    (04, 05)
│   ├── notify/    NotificationService.java, Sender.java       (04, 06)
│   └── Main.java
├── data/          messages & users are stored here
└── README.md
```

## Feature checklist (implement in this order, one git commit each)

1. Register + login with password hashing and a rate limiter        (phases 02, 08)
2. Issue a token after login; every command must carry a valid token (phase 08)
3. Public chat + private messages with @user                        (phase 07)
4. Persist message history to files; restore unread messages on login (phase 05)
5. "User X has unread messages" notification - virtual threads with a
   concurrency cap                                                    (phase 06)
6. Starred messages with EnumMap; search with Streams                (03, 04)
7. A custom @RateLimited annotation applied via reflection           (phase 09)
8. Attach jconsole / jstat to the running server and watch threads   (phase 09)
