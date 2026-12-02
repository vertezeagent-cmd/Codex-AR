<div align="center">

<a href="https://www.instagram.com/medou.20" target="_blank" rel="noopener noreferrer">
  <img src="https://img.shields.io/badge/Instagram-@medou.20-E4405F?style=for-the-badge&logo=instagram&logoColor=white" alt="Instagram @medou.20" height="40" />
</a>

<p>
  <strong>أهلاً بكم!</strong> يسعدني جداً مروركم ودعمكم للمشروع عبر متابعة حسابي على إنستغرام:
  <a href="https://www.instagram.com/medou.20" target="_blank" rel="noopener noreferrer"><strong>@medou.20</strong></a>
</p>

</div>

---

# Codex-AR

واجهة ويب حديثة مبنية بـ PHP للعمل مع **OpenAI Codex CLI** بكل سلاسة، مع دعم الجلسات والمحادثات المتعددة، وتدفق الاستجابات الفوري، وإدارة إعدادات العمل.

---

## التثبيت والتشغيل على Windows

### 1. المتطلبات الأساسية
قبل تشغيل المشروع على Windows، تأكد من تثبيت **Git** و **Node.js** و **PHP 8+** على جهازك. يمكنك تثبيتها بسرعة عبر `winget`:

```powershell
winget install Git.Git OpenJS.NodeJS.LTS PHP.PHP.8.3
```

> **ملاحظة:** بعد الانتهاء من التثبيت، أغلق نافذة الطرفية وأعد فتحها حتى يتم تحديث متغيرات البيئة (`PATH`).

---

### 2. التشغيل عبر PowerShell

افتح **PowerShell** ونفّذ الأوامر التالية بالترتيب (استبدل `YOUR_USERNAME` باسم مستخدم GitHub الخاص بك):

```powershell
# تحميل المشروع
git clone https://github.com/YOUR_USERNAME/Codex-AR.git
cd Codex-AR

# تثبيت Codex CLI عالمياً
npm install -g @openai/codex

# تسجيل الدخول إلى حساب Codex
codex login

# تشغيل خادم الويب المحلي
php -S 127.0.0.1:8080 -t public
```

بعد تشغيل الخادم، افتح المتصفح على العنوان:
`http://127.0.0.1:8080`

---

### 3. التشغيل عبر CMD (موجه الأوامر)

افتح **Command Prompt (CMD)** ونفّذ الأوامر التالية بالترتيب (استبدل `YOUR_USERNAME` باسم مستخدم GitHub الخاص بك):

```cmd
:: تحميل المشروع
git clone https://github.com/YOUR_USERNAME/Codex-AR.git
cd Codex-AR

:: تثبيت Codex CLI عالمياً
npm install -g @openai/codex

:: تسجيل الدخول إلى حساب Codex
codex login

:: تشغيل خادم الويب المحلي
php -S 127.0.0.1:8080 -t public
```

بعد تشغيل الخادم، افتح المتصفح على العنوان:
`http://127.0.0.1:8080`

---

### تخصيص مجلد العمل (اختياري)

إذا أردت تحديد مجلد مشروع معين يدوياً قبل تشغيل السيرفر:

* **في PowerShell:**
  ```powershell
  $env:CODEX_AR_WORKDIR="C:\path\to\your\project"
  php -S 127.0.0.1:8080 -t public
  ```

* **في CMD:**
  ```cmd
  set CODEX_AR_WORKDIR=C:\path\to\your\project
  php -S 127.0.0.1:8080 -t public
  ```

---

## التواصل والمتابعة

للتواصل أو متابعة التحديثات الجديدة، يسعدني زيارتكم على إنستغرام:
[https://www.instagram.com/medou.20](https://www.instagram.com/medou.20)
