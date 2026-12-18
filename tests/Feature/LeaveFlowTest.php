<?php

namespace Tests\Feature;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Services\LeaveService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $employee;

    private LeaveType $annual;

    protected function setUp(): void
    {
        parent::setUp();
        // Freeze time on a Monday so day counts are predictable.
        $this->travelTo(CarbonImmutable::parse('2027-03-01 09:00'));

        $this->manager = User::factory()->manager()->create();
        $this->employee = User::factory()->create(['manager_id' => $this->manager->id]);
        $this->annual = LeaveType::create(['code' => 'AL', 'name' => 'Annual Leave', 'default_days' => 14, 'min_notice_days' => 3]);
    }

    private function applyAs(User $user, array $overrides = [])
    {
        return $this->actingAs($user)->post(route('leave.store'), array_merge([
            'leave_type_id' => $this->annual->id,
            'start_date' => '2027-03-08',
            'end_date' => '2027-03-12',
        ], $overrides));
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_employee_applies_and_weekends_and_holidays_are_not_charged(): void
    {
        PublicHoliday::create(['date' => '2027-03-10', 'name' => 'Test Holiday']);

        // Fri 5 Mar to Wed 10 Mar: Sat/Sun skipped, Wed is a holiday.
        $this->applyAs($this->employee, ['start_date' => '2027-03-05', 'end_date' => '2027-03-10'])
            ->assertRedirect(route('leave.index'));

        $request = LeaveRequest::sole();
        $this->assertSame(3.0, $request->days); // Fri, Mon, Tue. Sat/Sun and Wed holiday skipped.
        $this->assertSame(LeaveStatus::Pending, $request->status);
    }

    public function test_half_day_counts_as_half_and_only_for_single_day(): void
    {
        $this->applyAs($this->employee, ['start_date' => '2027-03-08', 'end_date' => '2027-03-08', 'half_day' => 'am']);
        $this->assertSame(0.5, LeaveRequest::sole()->days);

        $this->applyAs($this->employee, ['start_date' => '2027-03-15', 'end_date' => '2027-03-16', 'half_day' => 'pm'])
            ->assertSessionHasErrors('half_day');
    }

    public function test_cannot_apply_more_than_available_balance_including_pending(): void
    {
        $this->applyAs($this->employee, ['start_date' => '2027-03-08', 'end_date' => '2027-03-19'])->assertSessionHasNoErrors(); // 10 days
        $this->applyAs($this->employee, ['start_date' => '2027-03-22', 'end_date' => '2027-03-26'])->assertSessionHasErrors('leave_type_id'); // 5 > 4 left
        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_overlapping_requests_are_blocked(): void
    {
        $this->applyAs($this->employee);
        $this->applyAs($this->employee, ['start_date' => '2027-03-12', 'end_date' => '2027-03-15'])->assertSessionHasErrors('start_date');
    }

    public function test_minimum_notice_is_enforced(): void
    {
        $this->applyAs($this->employee, ['start_date' => '2027-03-02', 'end_date' => '2027-03-02'])->assertSessionHasErrors('start_date');
    }

    public function test_manager_approves_and_balance_is_deducted(): void
    {
        $this->applyAs($this->employee);
        $request = LeaveRequest::sole();

        $this->actingAs($this->manager)->patch(route('approvals.approve', $request), ['remark' => 'Enjoy'])->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame(LeaveStatus::Approved, $request->status);
        $this->assertTrue($request->approver->is($this->manager));
        $balance = app(LeaveService::class)->balanceFor($this->employee, $this->annual, 2027);
        $this->assertSame(5.0, $balance->used);
        $this->assertSame(9.0, $balance->available());
    }

    public function test_reject_requires_a_remark_and_does_not_touch_balance(): void
    {
        $this->applyAs($this->employee);
        $request = LeaveRequest::sole();

        $this->actingAs($this->manager)->patch(route('approvals.reject', $request), [])->assertSessionHasErrors('remark');
        $this->actingAs($this->manager)->patch(route('approvals.reject', $request), ['remark' => 'Busy week'])->assertSessionHasNoErrors();

        $this->assertSame(LeaveStatus::Rejected, $request->fresh()->status);
        $this->assertSame(0.0, app(LeaveService::class)->balanceFor($this->employee, $this->annual, 2027)->used);
    }

    public function test_only_the_direct_manager_or_hr_can_decide(): void
    {
        $otherManager = User::factory()->manager()->create();
        $hr = User::factory()->hr()->create();
        $this->applyAs($this->employee);
        $request = LeaveRequest::sole();

        $this->actingAs($otherManager)->patch(route('approvals.approve', $request))->assertForbidden();
        $this->actingAs($this->employee)->patch(route('approvals.approve', $request))->assertForbidden();
        $this->actingAs($hr)->patch(route('approvals.approve', $request))->assertSessionHasNoErrors();
        $this->assertSame(LeaveStatus::Approved, $request->fresh()->status);
    }

    public function test_managers_cannot_approve_their_own_leave(): void
    {
        $this->applyAs($this->manager);
        $this->actingAs($this->manager)->patch(route('approvals.approve', LeaveRequest::sole()))->assertForbidden();
    }

    public function test_a_decided_request_cannot_be_decided_again(): void
    {
        $this->applyAs($this->employee);
        $request = LeaveRequest::sole();
        $this->actingAs($this->manager)->patch(route('approvals.approve', $request));
        $this->actingAs($this->manager)->patch(route('approvals.reject', $request), ['remark' => 'oops'])->assertSessionHasErrors('status');
        $this->assertSame(5.0, app(LeaveService::class)->balanceFor($this->employee, $this->annual, 2027)->used);
    }

    public function test_cancelling_an_approved_future_leave_refunds_the_balance(): void
    {
        $this->applyAs($this->employee);
        $request = LeaveRequest::sole();
        $this->actingAs($this->manager)->patch(route('approvals.approve', $request));

        $this->actingAs($this->employee)->patch(route('leave.cancel', $request))->assertSessionHasNoErrors();

        $this->assertSame(LeaveStatus::Cancelled, $request->fresh()->status);
        $this->assertSame(0.0, app(LeaveService::class)->balanceFor($this->employee, $this->annual, 2027)->used);
    }

    public function test_employees_cannot_cancel_someone_elses_leave(): void
    {
        $colleague = User::factory()->create(['manager_id' => $this->manager->id]);
        $this->applyAs($this->employee);
        $this->actingAs($colleague)->patch(route('leave.cancel', LeaveRequest::sole()))->assertForbidden();
    }

    public function test_all_pages_render_for_each_role(): void
    {
        $hr = User::factory()->hr()->create();
        $this->applyAs($this->employee);

        foreach (['dashboard', 'leave.index', 'leave.create', 'team.calendar'] as $route) {
            $this->actingAs($this->employee)->get(route($route))->assertOk();
        }
        foreach ([$this->manager, $hr] as $approver) {
            $this->actingAs($approver)->get(route('approvals.index'))->assertOk()->assertSee($this->employee->name);
            $this->actingAs($approver)->get(route('team.balances'))->assertOk();
        }
        $this->actingAs($this->employee)->get(route('approvals.index'))->assertForbidden();
    }

    public function test_demo_seeder_runs(): void
    {
        $this->seed();
        $this->assertGreaterThan(0, LeaveRequest::where('status', LeaveStatus::Pending)->count());
        $this->post(route('login'), ['email' => 'manager@leavedesk.test', 'password' => 'password'])->assertRedirect(route('dashboard'));
    }
}
