<?php

namespace Database\Seeders;

use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@noon.test')->first();
        $guardianOmar = User::where('email', 'guardian.omar@noon.test')->first();
        $guardianHind = User::where('email', 'guardian.hind@noon.test')->first();

        $yousef = User::where('email', 'student.yousef@noon.test')->first();
        $reem = User::where('email', 'student.reem@noon.test')->first();
        $khalid = User::where('email', 'student.khalid@noon.test')->first();

        $enrollmentYousef = $yousef ? StudentEnrollment::where('user_id', $yousef->id)->first() : null;
        $enrollmentReem = $reem ? StudentEnrollment::where('user_id', $reem->id)->first() : null;
        $enrollmentKhalid = $khalid ? StudentEnrollment::where('user_id', $khalid->id)->first() : null;

        // 1. Yousef Invoice (Partial)
        if ($enrollmentYousef) {
            $invoiceYousef = FeeInvoice::firstOrCreate(
                ['invoice_number' => 'INV-2026-001'],
                [
                    'student_enrollment_id' => $enrollmentYousef->id,
                    'guardian_id' => $guardianOmar?->id,
                    'total_amount' => 6000.00,
                    'paid_amount' => 3000.00,
                    'due_date' => now()->addMonth()->toDateString(),
                    'status' => 'partial',
                    'academic_year' => '2026-2027',
                    'semester' => 'الفصل الأول',
                    'description' => 'رسوم الفصل الدراسي الأول - القسط الأول مسدد',
                    'created_by' => $admin?->id,
                ]
            );

            FeePayment::firstOrCreate(
                ['reference_number' => 'PAY-TRX-8801'],
                [
                    'fee_invoice_id' => $invoiceYousef->id,
                    'amount_paid' => 3000.00,
                    'payment_date' => now()->subDays(5)->toDateString(),
                    'payment_method' => 'bank_transfer',
                    'receipt_path' => 'receipts/rec_8801.pdf',
                    'received_by' => $admin?->id,
                ]
            );
        }

        // 2. Reem Invoice (Paid)
        if ($enrollmentReem) {
            $invoiceReem = FeeInvoice::firstOrCreate(
                ['invoice_number' => 'INV-2026-002'],
                [
                    'student_enrollment_id' => $enrollmentReem->id,
                    'guardian_id' => $guardianOmar?->id,
                    'total_amount' => 6000.00,
                    'paid_amount' => 6000.00,
                    'due_date' => now()->addMonth()->toDateString(),
                    'status' => 'paid',
                    'academic_year' => '2026-2027',
                    'semester' => 'الفصل الأول',
                    'description' => 'رسوم الفصل الدراسي الأول كاملة مع الخصم الأخوي',
                    'created_by' => $admin?->id,
                ]
            );

            FeePayment::firstOrCreate(
                ['reference_number' => 'PAY-TRX-8802'],
                [
                    'fee_invoice_id' => $invoiceReem->id,
                    'amount_paid' => 6000.00,
                    'payment_date' => now()->subDays(8)->toDateString(),
                    'payment_method' => 'card',
                    'receipt_path' => 'receipts/rec_8802.pdf',
                    'received_by' => $admin?->id,
                ]
            );
        }

        // 3. Khalid Invoice (Unpaid)
        if ($enrollmentKhalid) {
            FeeInvoice::firstOrCreate(
                ['invoice_number' => 'INV-2026-003'],
                [
                    'student_enrollment_id' => $enrollmentKhalid->id,
                    'guardian_id' => $guardianHind?->id,
                    'total_amount' => 6500.00,
                    'paid_amount' => 0.00,
                    'due_date' => now()->addDays(15)->toDateString(),
                    'status' => 'unpaid',
                    'academic_year' => '2026-2027',
                    'semester' => 'الفصل الأول',
                    'description' => 'رسوم دراسية شاملة النقل المدرسي والمختبرات',
                    'created_by' => $admin?->id,
                ]
            );
        }
    }
}
