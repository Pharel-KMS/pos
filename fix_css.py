import re

path = r'D:\pos\assets\css\style.css'
with open(path, 'r', encoding='utf-8') as f:
    lines = f.readlines()

new_lines = []
in_desktop_media = False
in_mobile_media = False
in_sidebar_block = False
sidebar_depth = 0
desktop_sidebar_done = False
mobile_sidebar_done = False
in_close_btn_desktop = False
close_btn_depth = 0
close_btn_desktop_done = False

for i, line in enumerate(lines):
    # Track media queries
    if '@media (min-width: 1024px)' in line:
        in_desktop_media = True
        in_mobile_media = False
    if '@media (max-width: 1023px)' in line:
        in_mobile_media = True
        in_desktop_media = False
    if in_desktop_media and line.strip() == '}':
        in_desktop_media = False
    if in_mobile_media and line.strip() == '}':
        in_mobile_media = False

    # Detect .sidebar block start
    if re.match(r'^\s*\.sidebar\s*\{', line):
        in_sidebar_block = True
        sidebar_depth = 1
        new_lines.append(line)
        continue

    if in_sidebar_block:
        open_braces = line.count('{')
        close_braces = line.count('}')
        will_close = (sidebar_depth + open_braces - close_braces) <= 0

        if will_close:
            # Add modifications before closing brace
            if in_desktop_media and not desktop_sidebar_done:
                new_lines.append('\tbackground: #fff !important;\n')
                new_lines.append('\theight: calc(100vh - 72px) !important;\n')
                desktop_sidebar_done = True
            elif in_mobile_media and not mobile_sidebar_done:
                new_lines.append('\tbackground: #fff !important;\n')
                mobile_sidebar_done = True
            new_lines.append(line)
            in_sidebar_block = False
        else:
            new_lines.append(line)
            # Change top: 0 to top: 72px in desktop
            if in_desktop_media and re.match(r'^\s*top:\s*0\s*!important;\s*$', line):
                new_lines[-1] = '\ttop: 72px !important;\n'

        sidebar_depth += open_braces - close_braces
        continue

    # Detect .sidebar-close-btn block in desktop media
    if re.match(r'^\s*\.sidebar-close-btn\s*\{', line):
        look_ahead = ''.join(lines[i:i+15])
        if 'z-index: 1010' in look_ahead:
            in_close_btn_desktop = True
            close_btn_depth = 1
            new_lines.append(line)
            continue

    if in_close_btn_desktop:
        open_braces = line.count('{')
        close_braces = line.count('}')
        will_close = (close_btn_depth + open_braces - close_braces) <= 0

        if will_close:
            new_lines.append(line)
            in_close_btn_desktop = False
            close_btn_desktop_done = True
        else:
            # Replace position: absolute with static, remove top and left
            if re.match(r'^\s*position:\s*absolute\s*!important;\s*$', line):
                new_lines.append('\t\tposition: static !important;\n')
            elif re.match(r'^\s*top:\s*12px\s*!important;\s*$', line):
                pass  # skip
            elif re.match(r'^\s*left:\s*12px\s*!important;\s*$', line):
                pass  # skip
            else:
                new_lines.append(line)

        close_btn_depth += open_braces - close_braces
        continue

    new_lines.append(line)

# Remove empty lines
final_lines = []
prev_empty = False
for line in new_lines:
    is_empty = line.strip() == ''
    if not is_empty or not prev_empty:
        final_lines.append(line)
    prev_empty = is_empty

# Add .sidebar-header CSS at the end
sidebar_header_css = '''
.sidebar-header
{
	position: fixed !important;
	top: 72px !important;
	left: 0 !important;
	width: 320px !important;
	height: 44px !important;
	background: #fff !important;
	border-bottom: 1px solid var(--line) !important;
	z-index: 1030 !important;
	display: flex !important;
	align-items: center !important;
	justify-content: flex-end !important;
	padding-right: 12px !important;
}

.sidebar-header .sidebar-close-btn
{
	position: static !important;
	top: auto !important;
	left: auto !important;
	background: transparent !important;
	border: none !important;
	border-radius: 0 !important;
	width: auto !important;
	height: auto !important;
	display: flex !important;
	align-items: center !important;
	justify-content: center !important;
	cursor: pointer !important;
}
'''

final_text = '\n'.join(final_lines) + sidebar_header_css

with open(path, 'w', encoding='utf-8') as f:
    f.write(final_text)

print('Desktop sidebar done:', desktop_sidebar_done)
print('Mobile sidebar done:', mobile_sidebar_done)
print('Close btn desktop done:', close_btn_desktop_done)
