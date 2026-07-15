<?php
$current_page = basename($_SERVER['PHP_SELF']);
$base = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="<?php echo getOrgLogo(); ?>" alt="Logo" class="org-logo mb-2">
        <!-- <h6><?php echo getOrgName(); ?></h6>
        <small><?php echo getOrgPhone(); ?></small> -->
    </div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>index.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li class="nav-item border-top"></li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'register_person.php' || $current_page == 'view_people.php' || $current_page == 'person_ledger.php') ? 'active' : ''; ?> collapsed" href="#peopleSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false">
                <i class="fas fa-users"></i> Registrations
            </a>
            <div class="collapse <?php echo ($current_page == 'register_person.php' || $current_page == 'view_people.php' || $current_page == 'person_ledger.php') ? 'show' : ''; ?>" id="peopleSubmenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'register_person.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/register_person.php">
                            <i class="fas fa-user-plus"></i> New Registration
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'view_people.php' || $current_page == 'person_ledger.php') ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/view_people.php">
                            <i class="fas fa-users"></i> View Registrations
                        </a>
                    </li>
                </ul>
            </div>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page == 'cash_book.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/cash_book.php">
                <i class="fas fa-money-bill-wave"></i> Cash Book
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page == 'bank_book.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/bank_book.php">
                <i class="fas fa-university"></i> Bank Book
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'add_donation.php' || $current_page == 'view_donations.php' || $current_page == 'donations.php' || $current_page == 'donation_form.php') ? 'active' : ''; ?> collapsed" href="#donationsSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false">
                <i class="fas fa-hand-holding-heart"></i> Received Donations
            </a>
            <div class="collapse <?php echo ($current_page == 'add_donation.php' || $current_page == 'view_donations.php' || $current_page == 'donations.php' || $current_page == 'donation_form.php') ? 'show' : ''; ?>" id="donationsSubmenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'add_donation.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/add_donation.php">
                            <i class="fas fa-plus-circle"></i> Add Received Donation
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'view_donations.php' || $current_page == 'donations.php') ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/view_donations.php">
                            <i class="fas fa-list"></i> View  Received Donations
                        </a>
                    </li>
                </ul>
            </div>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'add_disbursement.php' || $current_page == 'view_disbursements.php' || $current_page == 'disbursements.php' || $current_page == 'disbursement_form.php') ? 'active' : ''; ?> collapsed" href="#disbursementsSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false">
                <i class="fas fa-donate"></i> Disbursed Donations
            </a>
            <div class="collapse <?php echo ($current_page == 'add_disbursement.php' || $current_page == 'view_disbursements.php' || $current_page == 'disbursements.php' || $current_page == 'disbursement_form.php') ? 'show' : ''; ?>" id="disbursementsSubmenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'add_disbursement.php' || $current_page == 'disbursement_form.php') ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/add_disbursement.php">
                            <i class="fas fa-plus-circle"></i> Add Disbursed Donation
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'view_disbursements.php' || $current_page == 'disbursements.php') ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/view_disbursements.php">
                            <i class="fas fa-list"></i> View Disbursed Donations
                        </a>
                    </li>
                </ul>
            </div>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($current_page == 'add_expense.php' || $current_page == 'view_expenses.php' || $current_page == 'expense_categories.php') ? 'active' : ''; ?> collapsed" href="#expensesSubmenu" data-bs-toggle="collapse" role="button" aria-expanded="false">
                <i class="fas fa-receipt"></i> Expenses
            </a>
            <div class="collapse <?php echo ($current_page == 'add_expense.php' || $current_page == 'view_expenses.php' || $current_page == 'expense_categories.php') ? 'show' : ''; ?>" id="expensesSubmenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'add_expense.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/add_expense.php">
                            <i class="fas fa-plus-circle"></i> Add Expense
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'view_expenses.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/view_expenses.php">
                            <i class="fas fa-list"></i> View Expenses
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'expense_report.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/expense_report.php">
                            <i class="fas fa-chart-pie"></i> Expense Report
                        </a>
                    </li>
                </ul>
            </div>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page == 'closing_report.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/closing_report.php">
                <i class="fas fa-chart-bar"></i> Disbursement Report
            </a>
        </li>
        <li class="nav-item border-top"></li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>pages/settings.php">
                <i class="fas fa-cog"></i> Settings
            </a>
        </li>
    </ul>
</div>
