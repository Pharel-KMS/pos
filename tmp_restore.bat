@echo off
setlocal EnableDelayedExpansion
set "path=D:\pos\views\layouts\app.php"
if exist "%path%" del "%path%"
echo ^<?php^>^>^>"%path%"
echo ^<?php>>"%path%"
