<?php

// كل تذكرة لها ملف مسارات خاص، وهنا فقط نحمّلها. هذا يمنع تضارب الدمج بين مسارات كل مهندس
// الملف يُحمَّل من bootstrap/app.php فيرث البادئة /api تلقائياً

require __DIR__.'/api/auth.php';   // تذكرة الهوية والمصادقة
require __DIR__.'/api/books.php';  // تذكرة التصنيفات والكتب
require __DIR__.'/api/orders.php';

// شريكك يضيف هنا سطر require لملف مساراته (مثلاً orders.php)
