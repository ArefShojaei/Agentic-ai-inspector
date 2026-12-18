// 🧩 انواع مشترک MiniFW — تمام قراردادهای سیستم‌ها در یک نگاه
// (Interfaces — بخش ۴ فایل زمینه: برای هر سیستم، قرارداد مشخص)

// ---------- HTTP ----------
export type HttpMethod = "GET" | "POST" | "PUT" | "PATCH" | "DELETE";

export interface RequestShape {
  method: HttpMethod;
  path: string;
  query: Record<string, string>;
  params: Record<string, string>;
  body: Record<string, unknown>;
  headers: Record<string, string>;
  ip: string;
}

export interface ResponseShape {
  status: number;
  headers: Record<string, string>;
  body: string | null;
}

/** خروجی نهایی handler — هر چیزی که JSON-شدنی باشد */
export type HandlerResult = ResponseShape | Record<string, unknown> | string | void;

export interface Context {
  app: import("./application.js").Application;
  request: RequestShape;
  response: MiniResponse;
  user: AuthUser | null;
}

export class MiniResponse {
  final: ResponseShape;
  constructor(final: ResponseShape = { status: 200, headers: {}, body: null }) { this.final = final; }

  status(code: number): this { this.final.status = code; return this; }
  header(name: string, value: string): this { this.final.headers[name] = value; return this; }
  get statusCode(): number { return this.final.status; }

  /** خروجی JSON — همان ResponseShape نهایی را برمی‌گرداند */
  json(data: unknown): ResponseShape {
    this.final.body = JSON.stringify(data);
    this.final.headers["content-type"] = "application/json; charset=utf-8";
    return this.final;
  }
}

// ---------- Routing ----------
export type Handler = (ctx: Context) => HandlerResult;

export interface CompiledRoute {
  method: HttpMethod;
  regex: RegExp;
  paramNames: string[];
  handler: Handler;
}

// ---------- Middleware ----------
export type Next = () => HandlerResult;
export type MiddlewareResult = ResponseShape | Record<string, unknown> | string | void;
export interface Middleware {
  (ctx: Context, next: Next): MiddlewareResult;
}

// ---------- Data ----------
export interface Identifiable { id: number; createdAt?: string; updatedAt?: string | null }

export interface QueryOptions<T> {
  page?: number;
  perPage?: number;
  filter?: Partial<Record<keyof T, unknown>>;
  search?: string;
  searchFields?: (keyof T)[];
  sort?: { by: keyof T; dir: "asc" | "desc" };
}

export interface Paginated<T> {
  data: T[];
  meta: { total: number; page: number; perPage: number; lastPage: number };
}

export interface IRepository<T extends Identifiable> {
  create(data: Omit<T, "id">): T;
  find(id: number | string): T | null;
  all(options?: QueryOptions<T>): Paginated<T>;
  update(id: number | string, changes: Partial<T>): T | null;
  delete(id: number | string): boolean;
  restore(id: number | string): boolean;
  count(): number;
}

// ---------- Events ----------
export interface EventMap {
  "user.registered": { userId: number; email: string };
  "article.created": { articleId: number; title: string };
  "article.published": { articleId: number; title: string };
  "article.updated": { articleId: number };
  "article.deleted": { articleId: number };
  "comment.created": { commentId: number; articleId: number };
  "like.toggled": { articleId: number; userId: number; liked: boolean };
  "app.error": { status: number; message: string };
}
export type EventName = keyof EventMap;
export type EventListener<K extends EventName> = (payload: EventMap[K]) => void;

// ---------- Auth ----------
export type Role = "admin" | "editor" | "reader";
export type Permission =
  | "article.create" | "article.update" | "article.delete"
  | "comment.moderate" | "user.manage";

export interface AuthUser { id: number; name: string; email: string; role: Role }

export const ROLE_PERMISSIONS: Record<Role, readonly Permission[]> = {
  admin:  ["article.create", "article.update", "article.delete", "comment.moderate", "user.manage"],
  editor: ["article.create", "article.update", "comment.moderate"],
  reader: [],
};

export function can(user: AuthUser | null, permission: Permission): boolean {
  return user !== null && ROLE_PERMISSIONS[user.role].includes(permission);
}

// ---------- Errors ----------
export class AppError extends Error {
  constructor(message: string, public status: number = 500) {
    super(message);
    this.name = this.constructor.name;
  }
}
export class ValidationError extends AppError {
  constructor(public errors: Record<string, string[]>) {
    super("اعتبارسنجی ناموفق بود", 422);
  }
}
export class NotFoundError extends AppError {
  constructor(what: string) { super(`${what} یافت نشد`, 404); }
}
