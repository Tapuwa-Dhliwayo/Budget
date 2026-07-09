package com.example.budgettracker

import com.example.budgettracker.data.entity.ExpenseEntity
import com.example.budgettracker.data.model.DebtStrategy
import com.example.budgettracker.data.model.DebtType
import com.example.budgettracker.data.model.ExtraIncomeAllocationType
import com.example.budgettracker.data.model.ExtraIncomeType
import com.example.budgettracker.data.repository.AnalyticsRepository
import com.example.budgettracker.data.repository.BudgetRepository
import com.example.budgettracker.data.repository.DebtRepository
import com.example.budgettracker.data.repository.ExtraIncomeRepository
import com.example.budgettracker.data.repository.GamificationRepository
import com.example.budgettracker.data.repository.UserProfileRepository
import com.example.budgettracker.data.repository.WeeklyAllowanceRepository
import com.example.budgettracker.ui.dashboard.DashboardViewModel
import kotlinx.coroutines.test.advanceUntilIdle
import kotlinx.coroutines.test.runTest
import org.junit.Assert.assertEquals
import org.junit.Rule
import org.junit.Test

@OptIn(kotlinx.coroutines.ExperimentalCoroutinesApi::class)
class DashboardViewModelTest {

    @get:Rule
    val mainDispatcherRule = MainDispatcherRule()

    @Test
    fun loadDashboard_createsMonthIfMissing_andUpdatesUiState() = runTest {
        // Arrange
        val monthlyBudgetDao = FakeMonthlyBudgetDao()
        val budgetRepository = BudgetRepository(monthlyBudgetDao)

        val analyticsRepository = AnalyticsRepository(
            expenseDao = FakeExpenseDao(),
            categoryDao = FakeCategoryDao(),
            monthlyBudgetDao = monthlyBudgetDao
        )

        val gamificationDao = FakeGamificationDao()
        val gamificationRepository = GamificationRepository(gamificationDao)

        val userProfileDao = FakeUserProfileDao()
        val userProfileRepository = UserProfileRepository(userProfileDao)
        val debtDao = FakeDebtDao()
        val debtPaymentDao = FakeDebtPaymentDao()
        val weeklyAllowanceRepository = WeeklyAllowanceRepository(
            weeklyAllowanceDao = FakeWeeklyAllowanceDao(),
            weeklyReviewDao = FakeWeeklyReviewDao(),
            weeklyCategoryAllowanceDao = FakeWeeklyCategoryAllowanceDao(),
            weeklyRecoveryActionDao = FakeWeeklyRecoveryActionDao(),
            expenseDao = FakeExpenseDao(),
            categoryDao = FakeCategoryDao()
        )

        val viewModel = DashboardViewModel(
            budgetRepository = budgetRepository,
            analyticsRepository = analyticsRepository,
            gamificationRepository = gamificationRepository,
            userProfileRepository = userProfileRepository,
            weeklyAllowanceRepository = weeklyAllowanceRepository,
            debtRepository = DebtRepository(debtDao, debtPaymentDao),
            extraIncomeRepository = ExtraIncomeRepository(FakeExtraIncomeDao(), debtDao)
        )

        // Act
        viewModel.loadDashboard("2026-01")
        advanceUntilIdle()

        // Assert: month created
        val savedMonth = monthlyBudgetDao.getMonth("2026-01")
        assertEquals("2026-01", savedMonth?.monthId)
        assertEquals(0.0, savedMonth?.startingFunds ?: 0.0, 0.01)

        // Assert: UI state updated
        val uiState = viewModel.uiState.value
        assertEquals(false, uiState.isLoading)
        assertEquals(null, uiState.error)
        assertEquals("2026-01", uiState.monthId)
        assertEquals(false, uiState.weeklyAllowance?.allowanceSet)
    }

    @Test
    fun loadDashboard_tracksExpensesAgainstIncomeAfterDebtAndExtraIncome() = runTest {
        val monthlyBudgetDao = FakeMonthlyBudgetDao()
        val budgetRepository = BudgetRepository(monthlyBudgetDao)
        budgetRepository.loadOrCreateMonth("2026-05", 10_000.0)

        val expenseDao = FakeExpenseDao()
        expenseDao.insertExpense(
            ExpenseEntity(
                amount = 3_000.0,
                description = "Monthly living costs",
                date = "2026-05-10",
                categoryId = 1L
            )
        )
        val analyticsRepository = AnalyticsRepository(
            expenseDao = expenseDao,
            categoryDao = FakeCategoryDao(),
            monthlyBudgetDao = monthlyBudgetDao
        )

        val debtDao = FakeDebtDao()
        val debtPaymentDao = FakeDebtPaymentDao()
        val debtRepository = DebtRepository(debtDao, debtPaymentDao)
        debtRepository.addDebt(
            name = "Credit Card",
            debtType = DebtType.CREDIT_CARD,
            startingBalance = 20_000.0,
            interestRate = 21.0,
            minimumPayment = 1_200.0,
            paymentDueDay = 25,
            isUnderDebtReview = false,
            interestStillApplies = true,
            strategy = DebtStrategy.HYBRID,
            notes = ""
        )

        val extraIncomeRepository = ExtraIncomeRepository(FakeExtraIncomeDao(), debtDao)
        extraIncomeRepository.addIncome(
            source = "Bonus",
            incomeType = ExtraIncomeType.BONUS,
            amount = 2_000.0,
            dateReceived = "2026-05-12",
            allocationType = ExtraIncomeAllocationType.DEBT_PAYMENT,
            linkedDebtId = null,
            notes = ""
        )

        val viewModel = DashboardViewModel(
            budgetRepository = budgetRepository,
            analyticsRepository = analyticsRepository,
            gamificationRepository = GamificationRepository(FakeGamificationDao()),
            userProfileRepository = UserProfileRepository(FakeUserProfileDao()),
            weeklyAllowanceRepository = WeeklyAllowanceRepository(
                weeklyAllowanceDao = FakeWeeklyAllowanceDao(),
                weeklyReviewDao = FakeWeeklyReviewDao(),
                weeklyCategoryAllowanceDao = FakeWeeklyCategoryAllowanceDao(),
                weeklyRecoveryActionDao = FakeWeeklyRecoveryActionDao(),
                expenseDao = expenseDao,
                categoryDao = FakeCategoryDao()
            ),
            debtRepository = debtRepository,
            extraIncomeRepository = extraIncomeRepository
        )

        viewModel.loadDashboard("2026-05")
        advanceUntilIdle()

        val uiState = viewModel.uiState.value
        val recoveryPlan = requireNotNull(uiState.monthlyRecoveryPlan)
        assertEquals(12_000.0, recoveryPlan.totalIncome, 0.01)
        assertEquals(2_000.0, recoveryPlan.debtCommitment, 0.01)
        assertEquals(10_000.0, recoveryPlan.spendableAfterCommitments, 0.01)
        assertEquals(7_000.0, recoveryPlan.remainingAfterExpenses, 0.01)
        assertEquals(10_000.0, uiState.totalBudget, 0.01)
        assertEquals(7_000.0, uiState.remaining, 0.01)
    }
}
