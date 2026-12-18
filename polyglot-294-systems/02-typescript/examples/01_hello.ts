// درس ۱: چرا TypeScript؟ — اولین برنامه
// اجرا:  node examples/01_hello.ts   (Node 24+ به‌صورت native اجرا می‌کند)
// بررسی تایپ:  npx tsc --noEmit examples/01_hello.ts

const appName: string = "MiniFW-TS";
const version: number = 1.0;

interface AppInfo {
  name: string;
  version: number;
}

const info: AppInfo = { name: appName, version };

console.log(`سلام از ${info.name} v${info.version}!`);

// حالا قدرت TS را ببینید — این خط را از کامنت دربیاورید:
// const bad: number = "این رشته است";   // ❌ TS2322: رشته به number قابل انتساب نیست
// console.log(bad);

// خطا قبل از اجرا گیر می‌افتد — همین یعنی TypeScript.
