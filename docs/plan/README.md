# Buying House ERP — পরিকল্পনার ডকুমেন্ট

এই ফোল্ডারে প্রজেক্টের সব পরিকল্পনা আছে। কাজ করার সময় এই ক্রমে দেখুন:

| ক্রম | ফাইল | কী আছে | কখন দেখবেন |
|---|---|---|---|
| ১ | [Buying_ERP_Decisions_Master](Buying_ERP_Decisions_Master.md) ([PDF](Buying_ERP_Decisions_Master.pdf)) | ১৪টি চূড়ান্ত সিদ্ধান্ত (সংস্করণ ১.১) | সবার আগে। কোনো অমিল হলে এটাই মানা হবে। |
| ২ | [Buying_ERP_Execution_Plan](Buying_ERP_Execution_Plan.md) ([PDF](Buying_ERP_Execution_Plan.pdf)) | ৫৬টি ধাপ, ১০টি ফেজ (সংস্করণ ১.১): প্রতিটা ধাপের লক্ষ্য, কোডে বদল, নতুন টেবিল, শেষের পরীক্ষা | প্রতিদিনের কাজে, ধাপ ধরে ধরে |
| ৩ | [Buying_ERP_Database_Design](Buying_ERP_Database_Design.md) ([PDF](Buying_ERP_Database_Design.pdf)) | ১৫৬টি নতুন টেবিল, ৩০টি বর্তমান টেবিলের বদল, মাইগ্রেশন ব্যাচ B0–B10 | মাইগ্রেশন, মডেল আর CRUD তৈরির সময় |
| ৪ | [Buying_ERP_Docs_QC_Audit](Buying_ERP_Docs_QC_Audit.md) ([PDF](Buying_ERP_Docs_QC_Audit.pdf)) | পুরনো ডকের ঘাটতি, কোন টেবিল বদলাবে, কোন নতুন টেবিল লাগবে | টেবিল ও ফর্ম ডিজাইনের সময় |
| ৫ | [Buying_ERP_Working_Plan](Buying_ERP_Working_Plan.md) ([PDF](Buying_ERP_Working_Plan.pdf)) | বর্তমান কোডের অবস্থা আর ফেজভিত্তিক পরিকল্পনা | পটভূমি বোঝার জন্য |

নিয়ম: কোনো সিদ্ধান্ত বদলালে আগে Decisions Master আপডেট হবে (নতুন সংস্করণ সহ), তারপর বাকি ফাইল।

পুরনো ডক (SRS v1.0, Modules.md, Module Summary PDF) `docs/` ফোল্ডারে আগের মতো আছে।

সার্ভারে চালু করা: [cPanel_Go_Live](cPanel_Go_Live.md) (cPanel-এ ধাপে ধাপে, সাথে সফটওয়্যারের System Health পাতা ও `php artisan erp:go-live-check`)।

মাইগ্রেশন: B0–B9 লেখা হয়েছে (`database/migrations/2026_12_15_*`, ১৯০টি ফাইল)। B10 (stocks ও office_commissions বাদ দেওয়া) কোডের ধাপের সাথে আসবে। প্রথম অ্যাডমিন: `php artisan erp:create-admin`।

শেষ হালনাগাদ: ১৫ ডিসেম্বর ২০২৬
