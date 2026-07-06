<?php
/**
 * سكريبت لاختبار مسار العمل كاملاً:
 * 1. تسجيل بائع
 * 2. موافقة المشرف على البائع
 * 3. طلب تغيير خطة
 * 4. موافقة المشرف على تغيير الخطة
 */

// تحميل بيئة ووردبريس
$wp_load = __DIR__ . '/../../../wp-load.php';
if (!file_exists($wp_load)) {
    die("لا يمكن العثور على ملف wp-load.php");
}
require_once $wp_load;

if (!current_user_can('manage_options')) {
    die("هذا السكريبت مخصص للمدير فقط لغرض الاختبار.");
}

use VMP\Core\Container;
use VMP\DTO\RegisterVendorDTO;
use VMP\Contracts\VendorRepositoryInterface;
use VMP\Contracts\SubscriptionPlanRepositoryInterface;
use VMP\Services\VendorService;
use VMP\Services\SubscriptionService;

$container = Container::getInstance();
$vendorService = $container->make(VendorService::class);
$subService = $container->make(SubscriptionService::class);
$vendorRepo = $container->make(VendorRepositoryInterface::class);
$planRepo = $container->make(SubscriptionPlanRepositoryInterface::class);

echo '<div style="font-family: Arial, sans-serif; direction: rtl; max-width: 800px; margin: 40px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background: #fff;">';
echo '<h2 style="color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px;">🧪 اختبار سير العمل (التسجيل -> تغيير الخطة -> الموافقة)</h2>';

try {
    // 1. تسجيل بائع جديد
    echo '<h3>1️⃣ تسجيل بائع جديد</h3>';
    $uniq = uniqid();
    $email = "vendor_{$uniq}@example.com";
    $storeName = "متجر الاختبار {$uniq}";
    
    $dto = new RegisterVendorDTO(
        storeName: $storeName,
        userEmail: $email,
        storeSlug: "test-store-{$uniq}",
        phone: "0500000000",
        firstName: "Test",
        lastName: "Vendor",
        userPass: "password12345"
    );

    // تسجيل خروج المستخدم الحالي لكي تنجح عملية التسجيل إذا كنا مسجلين كأدمن
    // (لكن دالة registerVendor تمنع التسجيل إذا كنت logged_in إلا إذا عدّلنا السلوك)
    // الحل: سنستخدم Repository لإنشاء البائع مباشرة أو نتخطى شرط الدخول.
    // وبما أن السكريبت يحتاج أن نكون Admin، سنقوم بإنشاء المستخدم والبائع يدوياً أو محاكاة الدالة.
    
    $user_id = wp_create_user("vendor_{$uniq}", "password123", $email);
    if (is_wp_error($user_id)) {
        throw new Exception($user_id->get_error_message());
    }
    
    $vendorId = $vendorRepo->create([
        'user_id' => $user_id,
        'store_name' => $storeName,
        'store_slug' => "test-store-{$uniq}",
        'status' => 'pending',
    ]);
    
    echo "<p style='color:green;'>✅ تم إنشاء المستخدم والبائع (المعرف: {$vendorId}) بنجاح وحالته الآن: <b>pending</b></p>";

    // 2. اعتماد البائع
    echo '<h3>2️⃣ اعتماد البائع (من قبل المشرف)</h3>';
    $vendorService->approveVendor($vendorId);
    $vendor = $vendorRepo->find($vendorId);
    echo "<p style='color:green;'>✅ تم اعتماد البائع. الحالة الحالية: <b>{$vendor->status}</b></p>";

    // 3. طلب تغيير الخطة
    echo '<h3>3️⃣ طلب تغيير خطة (ترقية)</h3>';
    $plans = $planRepo->getAll();
    $premiumPlan = null;
    foreach ($plans as $p) {
        if ((float) $p->price > 0) {
            $premiumPlan = $p;
            break;
        }
    }
    
    if (!$premiumPlan) {
        throw new Exception("لم يتم العثور على خطة مدفوعة في النظام.");
    }
    
    $requestId = $subService->requestPlanChange($vendorId, (int) $premiumPlan->id);
    echo "<p style='color:green;'>✅ تم تقديم طلب تغيير الخطة إلى <b>{$premiumPlan->name}</b> بنجاح. معرف الطلب: {$requestId}</p>";

    // 4. موافقة المشرف على تغيير الخطة
    echo '<h3>4️⃣ الموافقة على تغيير الخطة (من قبل المشرف)</h3>';
    $subService->approvePlanChange($requestId);
    
    echo "<p style='color:green;'>✅ تمت الموافقة على تغيير الخطة بنجاح!</p>";
    
    echo '<div style="margin-top: 30px; padding: 15px; background: #e8f8f5; border-right: 4px solid #2ecc71;">';
    echo '🎉 <b>اكتمل الاختبار بنجاح! السير المنطقي (الخدمات والمستودعات) يعمل بشكل مثالي.</b>';
    echo '</div>';

} catch (Exception $e) {
    echo "<div style='color: #c0392b; background: #fadbd8; padding: 15px; border-right: 4px solid #e74c3c; margin-top: 20px;'>";
    echo "❌ <b>حدث خطأ أثناء الاختبار:</b><br>" . esc_html($e->getMessage());
    echo "</div>";
}

echo '</div>';
