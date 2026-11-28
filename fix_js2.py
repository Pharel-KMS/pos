path = r"D:/pos/assets/js/script.js"
with open(path, "r", encoding="utf-8") as f:
    c = f.read()
marker = "// ===== Sidebar gauche"
idx = c.find(marker)
if idx >= 0:
    injection = "\n// Fonctions $ et $$ globales pour le code sidebar\nfunction $(sel, ctx=document){ return ctx.querySelector(sel); }\nfunction $$(sel, ctx=document){ return Array.from(ctx.querySelectorAll(sel)); }\n"
    c = c[:idx] + injection + c[idx:]
    with open(path, "w", encoding="utf-8") as f:
        f.write(c)
    print("Fonctions $ et $$ ajoutees")
else:
    print("Marker introuvable")

