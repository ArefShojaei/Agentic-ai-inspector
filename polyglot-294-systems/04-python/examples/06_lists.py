# درس ۶: لیست‌ها و comprehension — map/filter یک‌خطی
nums = [5, 3, 8, 1, 9]
print(len(nums), nums[0], nums[-1])
nums.append(10); nums.sort(); print(nums)

doubled = [n * 2 for n in nums]              # ← comprehension
big = [n for n in nums if n > 4]
total = sum(nums)
print(doubled, big, total)

# معادل function style:
print(list(map(lambda n: n * 2, nums)), list(filter(lambda n: n > 4, nums)))

# generator — حافظه‌ساز برای داده‌ی بزرگ:
gen = (n * n for n in range(5))
print(list(gen))
