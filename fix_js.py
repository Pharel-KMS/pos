import sys
with open("D:/pos/assets/js/script.js", "r", encoding="utf-8") as f:
    c = f.read()
marker = "// ===== Sidebar gauche — ouverture/fermeture"
idx = c.find(marker)
if idx == -1:
    print("Marker not found")
else:
    injection = """// Fonctions $ et $$ globales pour le code sidebar
function $(sel, ctx=document){ return ctx.querySelector(sel); }
function $$(sel, ctx=document){ return Array.from(ctx.querySelectorAll(sel)); }

"""
    new = c[:idx] + injection + c[idx:]
    with open("D:/pos/assets/js/script.js", "w", encoding="utf-8") as f:
        f.write(new)
    print("Injection done")

