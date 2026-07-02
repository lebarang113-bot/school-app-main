<?php
define('APP_NAME',         'AssignmentHub');
define('UPLOAD_DIR',       ROOT_DIR . '/uploads');
define('MAX_UPLOAD_BYTES', 50 * 1024 * 1024);  // 50 MB
define('MAX_REPORT_BYTES', 10 * 1024 * 1024);  // 10 MB

define('ALLOWED_EXTS', [
    'pdf','doc','docx','ppt','pptx','xls','xlsx',
    'jpg','jpeg','png','gif','zip','rar','txt',
]);
define('REPORT_ALLOWED_EXTS', ['jpg','jpeg','png','pdf','doc','docx']);

define('SUBJECTS', [
    'Toán học','Vật lý','Hóa học','Sinh học','Ngữ văn',
    'Tiếng Anh','Lịch sử','Địa lý','Tin học','GDCD','Thể dục','Kinh tế',
]);
