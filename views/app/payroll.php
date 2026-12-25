<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Payroll &amp; Staff Salaries</h1>
    <p class="text-sm text-slate-600">Manage employees, monthly salary runs, allowances, TDS deductions, and payouts.</p>
  </div>
  <div class="flex items-center gap-2">
    <button type="button" data-modal-open="addEmpModal" class="btn btn-secondary btn-sm">
      <i data-lucide="user-plus" class="w-4 h-4"></i> Add Employee
    </button>
    <button type="button" data-modal-open="runPayrollModal" class="btn btn-primary btn-sm">
      <i data-lucide="banknote" class="w-4 h-4"></i> Pay Salary
    </button>
  </div>
</div>

<!-- Summary Cards -->
<div class="grid sm:grid-cols-3 gap-4 mb-6">
  <div class="card p-5">
    <div class="text-xs font-semibold uppercase text-slate-600">Active Employees</div>
    <div class="mt-2 text-2xl font-bold text-slate-900"><?= count($employees) ?></div>
  </div>
  <div class="card p-5">
    <div class="text-xs font-semibold uppercase text-slate-600">Monthly Salary Commitment</div>
    <div class="mt-2 text-2xl font-bold text-blue-700"><?= e(money($monthlyCommitment, $cur)) ?></div>
  </div>
  <div class="card p-5">
    <div class="text-xs font-semibold uppercase text-slate-600">Total Disbursed (Shown)</div>
    <div class="mt-2 text-2xl font-bold text-green-700"><?= e(money($totalPaid, $cur)) ?></div>
  </div>
</div>

<div class="grid lg:grid-cols-3 gap-6">
  <!-- Employees -->
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b font-semibold text-slate-900">Staff Directory</div>
    <div class="divide-y divide-slate-100">
      <?php if (empty($employees)): ?>
        <div class="p-6 text-center text-sm text-slate-500">No employees added yet.</div>
      <?php else: foreach ($employees as $emp): ?>
        <div class="p-4 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="font-semibold text-slate-900 truncate"><?= e($emp['name']) ?></div>
            <div class="text-xs text-slate-600"><?= e($emp['designation'] ?? 'Staff') ?> · <?= e($emp['phone'] ?? '—') ?></div>
          </div>
          <div class="text-right shrink-0">
            <div class="text-sm font-bold text-slate-900"><?= e(money((float) $emp['basic_salary'] + (float) $emp['allowance'], $cur)) ?></div>
            <div class="text-xs text-slate-600">/ month</div>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <!-- Payroll History -->
  <div class="card overflow-hidden lg:col-span-2">
    <div class="px-5 py-3.5 border-b font-semibold text-slate-900">Salary Payout History</div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Month</th><th>Employee</th><th class="text-right">Gross</th><th class="text-right">TDS</th><th class="text-right">Net Paid</th><th>Status</th></tr></thead>
        <tbody>
          <?php if (empty($runs)): ?>
            <tr><td colspan="6" class="text-center text-slate-500 py-8">No salary payouts recorded yet.</td></tr>
          <?php else: foreach ($runs as $pr): ?>
            <tr>
              <td class="font-medium text-xs"><?= e($pr['payroll_month']) ?></td>
              <td class="font-semibold text-slate-900"><?= e($pr['employee_name']) ?></td>
              <td class="text-right"><?= e(money((float) $pr['basic_salary'] + (float) $pr['allowance'], $cur)) ?></td>
              <td class="text-right text-xs text-slate-600"><?= e(money($pr['tds_deduction'], $cur)) ?></td>
              <td class="text-right font-bold text-green-700"><?= e(money($pr['net_salary'], $cur)) ?></td>
              <td><span class="badge badge-green"><?= e($pr['status']) ?></span></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Employee Modal -->
<div id="addEmpModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Add Employee</h2>
      <button type="button" data-modal-close class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/payroll/employees') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Full Name *</label><input type="text" name="name" required class="input"></div>
        <div><label class="label">Designation</label><input type="text" name="designation" class="input" placeholder="Cashier / Manager"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Phone</label><input type="text" name="phone" class="input"></div>
        <div><label class="label">PAN Number</label><input type="text" name="pan_number" class="input font-mono"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Basic Salary *</label><input type="number" step="0.01" min="0" name="basic_salary" required class="input"></div>
        <div><label class="label">Allowance</label><input type="number" step="0.01" min="0" name="allowance" value="0" class="input"></div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Employee</button>
      </div>
    </form>
  </div>
</div>

<!-- Pay Salary Modal -->
<div id="runPayrollModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Record Salary Payout</h2>
      <button type="button" data-modal-close class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/payroll/run') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Employee *</label>
          <select name="employee_id" required class="input">
            <?php foreach ($employees as $emp): ?>
              <option value="<?= (int) $emp['id'] ?>"><?= e($emp['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div><label class="label">Payroll Month *</label><input type="text" name="payroll_month" required value="Poush 2083" class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">TDS Deduction (NPR)</label><input type="number" step="0.01" min="0" name="tds_deduction" value="0" class="input"></div>
        <div><label class="label">Other Deduction</label><input type="number" step="0.01" min="0" name="other_deduction" value="0" class="input"></div>
      </div>
      <div>
        <label class="label">Payment Method</label>
        <select name="payment_method" class="input"><option value="bank_transfer">Bank Transfer</option><option value="cash">Cash</option><option value="eSewa">eSewa</option><option value="Khalti">Khalti</option></select>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Post Salary Payout</button>
      </div>
    </form>
  </div>
</div>
