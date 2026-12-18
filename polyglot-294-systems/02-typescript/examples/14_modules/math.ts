// ماژول math با exportهای تایپ‌دار
export interface Point { x: number; y: number }

export function add(a: number, b: number): number { return a + b; }

export const distance = (p1: Point, p2: Point): number =>
  Math.hypot(p2.x - p1.x, p2.y - p1.y);

export default class Calculator {
  static version = "1.0";
}
