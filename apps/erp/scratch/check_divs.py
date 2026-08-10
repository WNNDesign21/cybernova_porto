
def check_div_balance(filename):
    with open(filename, 'r') as f:
        lines = f.readlines()
    
    stack = []
    for i, line in enumerate(lines):
        line_num = i + 1
        # Very simple check, ignores strings/comments
        opens = line.count('<div')
        closes = line.count('</div>')
        
        for _ in range(opens):
            stack.append(line_num)
        for _ in range(closes):
            if stack:
                stack.pop()
            else:
                print(f"Extra closing div at line {line_num}")
    
    if stack:
        print(f"Unclosed divs starting at lines: {stack}")
    else:
        print("Divs are balanced")

check_div_balance('resources/views/livewire/manager/financial-analysis.blade.php')
