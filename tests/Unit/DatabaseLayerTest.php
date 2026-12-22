<?php

namespace Tests\Unit;

use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\AcademicTimetable;
use App\Models\Admin;
use App\Models\FeeInvoice;
use App\Models\HrEmployee;
use App\Models\HrPayroll;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseLayerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Test user roles and guardian-student relationships.
     */
    public function test_users_and_guardian_relationships(): void
    {
        $admin = Admin::where('email', 'admin@noon.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->isAdmin());

        $guardian = User::where('email', 'guardian.omar@noon.test')->first();
        $this->assertNotNull($guardian);
        $this->assertTrue($guardian->isGuardian());
        $this->assertGreaterThan(0, $guardian->children()->count());

        $student = User::where('email', 'student.yousef@noon.test')->first();
        $this->assertNotNull($student);
        $this->assertTrue($student->isStudent());
        $this->assertGreaterThan(0, $student->guardians()->count());
    }

    /**
     * Test academic structure and enrollments.
     */
    public function test_academic_structure_and_enrollments(): void
    {
        $grade = AcademicGrade::where('level', 1)->first();
        $this->assertNotNull($grade);
        $this->assertGreaterThan(0, $grade->sections()->count());
        $this->assertGreaterThan(0, $grade->subjects()->count());

        $section = AcademicSection::where('name', 'الشعبة (أ)')->first();
        $this->assertNotNull($section);
        $this->assertGreaterThan(0, $section->enrollments()->count());
        $this->assertGreaterThan(0, $section->subjects()->count());

        $enrollment = StudentEnrollment::first();
        $this->assertNotNull($enrollment);
        $this->assertNotNull($enrollment->user);
        $this->assertNotNull($enrollment->section);
    }

    /**
     * Test HR payroll calculations and employee relations.
     */
    public function test_hr_payroll_and_employee_relations(): void
    {
        $teacher = HrEmployee::first();
        $this->assertNotNull($teacher);
        $this->assertNotNull($teacher->department);
        $this->assertGreaterThan(0, $teacher->payrolls()->count());

        $payroll = $teacher->payrolls()->first();
        $this->assertNotNull($payroll);
        $this->assertEquals('paid', $payroll->status);
        $this->assertTrue($payroll->isPaid());

        $totals = HrPayroll::totalsFor($teacher, 2026, 10);
        $this->assertArrayHasKey('base_salary', $totals);
        $this->assertArrayHasKey('net_salary', $totals);
    }

    /**
     * Test fee invoices and balance calculations.
     */
    public function test_fee_invoices_and_balances(): void
    {
        $invoice = FeeInvoice::where('invoice_number', 'INV-2026-001')->first();
        $this->assertNotNull($invoice);
        $this->assertEquals(6000.00, (float) $invoice->total_amount);
        $this->assertEquals(3000.00, (float) $invoice->paid_amount);
        $this->assertEquals(3000.00, (float) $invoice->remaining_balance);
        $this->assertFalse($invoice->isPaid());

        $paidInvoice = FeeInvoice::where('invoice_number', 'INV-2026-002')->first();
        $this->assertNotNull($paidInvoice);
        $this->assertTrue($paidInvoice->isPaid());
    }

    /**
     * Test academic timetables and slots.
     */
    public function test_academic_timetable_and_slots(): void
    {
        $timetable = AcademicTimetable::where('status', 'active')->first();
        $this->assertNotNull($timetable);
        $this->assertTrue($timetable->isActiveDefault());
        $this->assertGreaterThan(0, $timetable->slots()->count());

        $slot = $timetable->slots()->where('is_break', false)->first();
        $this->assertNotNull($slot);
        $this->assertNotNull($slot->subject);
        $this->assertNotNull($slot->teacher);
    }
}
