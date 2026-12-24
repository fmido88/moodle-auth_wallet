<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Arabic language strings for auth_wallet.
 *
 * @package     auth_wallet
 * @copyright   2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['applytoall'] = 'تطبيق على الجميع';
$string['applytoall_desc'] = 'تطبيق تأكيد الرصيد أو الرسوم على جميع طرق المصادقة الأخرى.';
$string['auth_walletdescription'] = '<p>التسجيل الذاتي بناءً على رصيد المستخدم يتيح للمستخدم إنشاء حسابه بنفسه من زر \'إنشاء حساب جديد\' في صفحة الدخول. ثم يصله بريد اختياري يحتوي على رابط آمن، أو يتم تحويله إلى صفحة يؤكد منها حسابه. عمليات الدخول التالية تتحقق من اسم المستخدم وكلمة المرور بالقيم المخزنة في قاعدة بيانات مودل.</p><p>ملاحظة: بالإضافة إلى تفعيل الإضافة، يجب اختيار "التسجيل برصيد المحفظة" من قائمة التسجيل الذاتي في صفحة \'إدارة المصادقة\'.</p>';
$string['auth_walletnoemail'] = 'حاولنا إرسال بريد إليك لكن فشل الإرسال!';
$string['auth_walletrecaptcha'] = 'يضيف عنصر تحقق مرئي/صوتي إلى صفحة التسجيل للمستخدمين المسجلين بالبريد. هذا يحمي موقعك من الرسائل المزعجة. راجع https://www.google.com/recaptcha لمزيد من التفاصيل.';
$string['auth_walletrecaptcha_key'] = 'تفعيل عنصر reCAPTCHA';
$string['auth_walletsettings'] = 'الإعدادات';
$string['balance_required'] = 'رصيد مطلوب';
$string['bulk_user_confirm'] = 'تأكيد الدفع (مصادقة المحفظة)';
$string['cleanup_nonconfirmed'] = 'تنظيف المستخدمين غير المؤكدين برصيد المحفظة';
$string['confirmcriteria'] = 'شرط التأكيد';
$string['confirmcriteria_desc'] = 'اختر هل يتطلب التأكيد دفع رسوم أو وجود مبلغ معين في المحفظة.';
$string['debitextrafee_desc'] = 'رسوم إضافية لتأكيد التسجيل.';
$string['debitfee_desc'] = 'رسوم تأكيد التسجيل';
$string['emailconfirm'] = 'إرسال بريد التأكيد';
$string['emailconfirm_desc'] = 'إرسال بريد تأكيد أولاً ثم تحويل المستخدم إلى صفحة الشحن لشحن المحفظة بالحد الأدنى المطلوب.';
$string['extra_fee'] = 'رسوم إضافية';
$string['extra_fee_desc'] = 'خصم رسوم إضافية من الرصيد بعد التأكيد.<br>ملاحظة: تأكد أن الرسوم الإضافية أقل من الرصيد المطلوب، وإلا ستظهر رسالة خطأ في التأكيد.';
$string['extra_fee_error'] = 'لا يمكن تحديد رسوم إضافية أكبر من الرصيد المطلوب.';
$string['extrafeerequired'] = '<p>ملاحظة: سيتم خصم رسوم إضافية قدرها {$a} بعد التأكيد.</p>';
$string['fee_required'] = '<h6>مرحباً {$a->name}</h6>
<p>لإكمال تسجيلك يجب دفع رسوم التأكيد {$a->required} {$a->currency} من محفظتك.</p>
<p><strong>رصيدك الحالي {$a->balance} {$a->currency}</strong></p>
<p>تحتاج إلى شحن محفظتك بمبلغ {$a->rest} {$a->currency} لإتمام الدفع</p>';
$string['feerequired'] = 'رسوم مطلوبة';
$string['manual_confirm'] = 'تأكيد رصيد المحفظة يدوياً للمستخدمين';
$string['mobile_balancerequired'] = 'حسابك غير مفعل بعد. أضف رصيدا من الموقع حتى يصبح في محفظتك {$a} على الأقل، ثم حاول مرة أخرى في التطبيق.';
$string['mobile_feerequired'] = 'حسابك غير مفعل بعد. ادفع الدفعة الأولى وقدرها {$a} من الموقع، ثم حاول مرة أخرى في التطبيق.';
$string['mobileblock'] = 'اشتراط الدفع في تطبيق Moodle';
$string['mobileblock_desc'] = 'يمكن للمستخدمين الذين لم يدفعوا الدفعة الأولى تسجيل الدخول إلى تطبيق Moodle، لكن تظهر لهم رسالة بالمبلغ المطلوب بدلا من مقرراتهم. ويمكنهم فتح صفحة المحفظة في التطبيق. عند إيقاف هذا الإعداد يمكنهم استخدام التطبيق دون دفع. وكما في الموقع، تُخصم الرسوم من المحفظة عندما يكفي الرصيد.';
$string['payment_required'] = '<h6>مرحباً {$a->name}</h6>
<p>لإكمال تسجيلك يجب أن يكون في محفظتك رصيد {$a->required} {$a->currency}.</p>
<p><strong>رصيدك الحالي {$a->balance} {$a->currency}</strong></p>
<p>تحتاج إلى شحن محفظتك بمبلغ {$a->rest} {$a->currency}</p>
{$a->extrafee}';
$string['pluginname'] = 'التسجيل بتأكيد رصيد المحفظة';
$string['privacy:metadata:auth_wallet_confirm'] = 'تخزن إضافة التسجيل بتأكيد رصيد المحفظة بيانات المستخدم لمعرفة هل تم تأكيده بالدفع أم لا.';
$string['privacy:metadata:auth_wallet_confirm:confirmed'] = 'هل تم تأكيد المستخدم أم لا بعد.';
$string['privacy:metadata:auth_wallet_confirm:userid'] = 'معرف المستخدم.';
$string['privacy:metadata:preference:auth_wallet_balanceconfirm'] = 'هل تم تأكيد المستخدم بدفع المحفظة أو بشرط الرصيد.';
$string['privacy:metadata:preference:auth_wallet_wantsurl'] = 'الصفحة التي أراد المستخدم الوصول إليها قبل التسجيل، تُستخدم لإعادته إليها بعد التأكيد.';
$string['required_balance'] = 'الحد الأدنى للرصيد المطلوب.';
$string['required_balance_desc'] = 'الحد الأدنى للرصيد الذي يجب على المستخدم شحنه في المحفظة لتأكيد التسجيل';
$string['required_fee'] = 'الرسوم المطلوبة';
$string['required_fee_desc'] = 'الحد الأدنى لرسوم الدفع المطلوبة لتأكيد الحساب.';
$string['settingerror'] = 'خطأ في الإعدادات، من فضلك تواصل مع الدعم.';
$string['usersconfirmed'] = 'تم تأكيد {$a} مستخدم.';
$string['wallet:manualconfirm'] = 'تأكيد مستخدمي التسجيل بالمحفظة يدوياً';
