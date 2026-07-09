package com.example.budgettracker.ui.dashboard

import android.os.Build
import androidx.annotation.RequiresApi
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.budgettracker.data.model.MonthlyRecoveryPlan
import com.example.budgettracker.data.repository.AnalyticsRepository
import com.example.budgettracker.data.repository.BudgetRepository
import com.example.budgettracker.data.repository.DebtRepository
import com.example.budgettracker.data.repository.ExtraIncomeRepository
import com.example.budgettracker.data.repository.GamificationRepository
import com.example.budgettracker.data.repository.UserProfileRepository
import com.example.budgettracker.data.repository.WeeklyAllowanceRepository
import com.example.budgettracker.utils.CurrencyUtils
import com.example.budgettracker.utils.DateUtils
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

class DashboardViewModel(
    private val budgetRepository: BudgetRepository,
    private val analyticsRepository: AnalyticsRepository,
    private val gamificationRepository: GamificationRepository,
    private val userProfileRepository: UserProfileRepository,
    private val weeklyAllowanceRepository: WeeklyAllowanceRepository,
    private val debtRepository: DebtRepository,
    private val extraIncomeRepository: ExtraIncomeRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(DashboardUiState())
    val uiState: StateFlow<DashboardUiState> = _uiState.asStateFlow()

    @RequiresApi(Build.VERSION_CODES.O)
    fun loadDashboard(monthId: String = DateUtils.getCurrentMonthId()) {
        viewModelScope.launch {
            _uiState.value = DashboardUiState(isLoading = true, monthId = monthId)

            try {
                // Users should set their budget via Edit Budget dialog
                val existingMonth = budgetRepository.getMonth(monthId)
                if (existingMonth == null) {
                    // Create month with 0.0 - user must set budget via Edit Budget
                    budgetRepository.loadOrCreateMonth(monthId, 0.0)
                }

                // Get user name
                val user = userProfileRepository.getOrCreateUser()
                val userName = user.firstName

                // Analytics
                val overview = analyticsRepository.getMonthlyOverview(monthId)
                val topCategories =
                    analyticsRepository.getCategorySpending(monthId).take(3)
                val allCategories = analyticsRepository.getCategorySpending(monthId)

                //Get Daily spending Trends
                val dailyTrend = analyticsRepository.getDailySpendingTrend(monthId, 7)

                // Get month comparison
                val comparison = analyticsRepository.compareWithPreviousMonth(monthId)
                val comparisonText = if (comparison.previousMonth != null) {
                    val diff = comparison.difference
                    val sign = if (diff >= 0) "+" else ""
                    val percentage = String.format("%.1f", comparison.percentageChange)
                    "$sign${CurrencyUtils.format(diff)} ($sign$percentage%) vs last month"
                } else {
                    "No previous month data"
                }

                // Gamification
                val gamification = gamificationRepository.getGamificationStatus()
                val weeklyAllowance = weeklyAllowanceRepository.getCurrentWeekSummary()
                val weeklyAllowanceHistory = weeklyAllowanceRepository.getRecentWeekSummaries(limit = 4)
                val recoveryPlan = buildMonthlyRecoveryPlan(monthId, overview.totalBudget, overview.totalSpent)

                _uiState.value = DashboardUiState(
                    isLoading = false,
                    monthId = monthId,
                    totalBudget = recoveryPlan.spendableAfterCommitments,
                    totalSpent = overview.totalSpent,
                    remaining = recoveryPlan.remainingAfterExpenses,
                    percentageUsed = recoveryPlan.percentageUsed,
                    isOverBudget = recoveryPlan.isOverPlan,
                    topCategories = topCategories,
                    streak = gamification.currentStreak,
                    badges = gamification.badgesEarned,
                    dailySpendingTrend = dailyTrend,
                    categoryBreakdown = allCategories,
                    previousMonthComparison = comparisonText,
                    userName = userName,
                    weeklyAllowance = weeklyAllowance,
                    weeklyAllowanceHistory = weeklyAllowanceHistory,
                    monthlyRecoveryPlan = recoveryPlan
                )

            } catch (e: Exception) {
                _uiState.value = DashboardUiState(
                    isLoading = false,
                    error = "Failed to load dashboard"
                )
            }
        }
    }

    private suspend fun buildMonthlyRecoveryPlan(
        monthId: String,
        baseIncome: Double,
        totalSpent: Double
    ): MonthlyRecoveryPlan {
        val extraIncome = extraIncomeRepository.getMonthlyImpact(monthId)
        val debtBosses = debtRepository.getDebtBosses()
        val debtBattle = debtRepository.getMonthlyBattleSummary(monthId)
        val requiredDebtMinimums = debtBosses
            .filter { it.closedDate == null }
            .sumOf { it.minimumPayment }
        val actualDebtPayments = debtBattle.minimumPayments + debtBattle.extraPayments
        val debtCommitment = maxOf(
            requiredDebtMinimums,
            actualDebtPayments,
            extraIncome.debtRecoveryAmount
        )
        val savingsAndGoalsCommitment = extraIncome.savingsAndGoalsAmount
        val totalIncome = baseIncome + extraIncome.totalIncome
        val totalCommitments = debtCommitment + savingsAndGoalsCommitment
        val spendableAfterCommitments = totalIncome - totalCommitments
        val remainingAfterExpenses = spendableAfterCommitments - totalSpent
        val percentageUsed = if (spendableAfterCommitments > 0.0) {
            (totalSpent / spendableAfterCommitments) * 100.0
        } else {
            if (totalSpent > 0.0) 100.0 else 0.0
        }

        return MonthlyRecoveryPlan(
            monthId = monthId,
            baseIncome = baseIncome,
            extraIncome = extraIncome.totalIncome,
            totalIncome = totalIncome,
            requiredDebtMinimums = requiredDebtMinimums,
            actualDebtPayments = actualDebtPayments,
            debtCommitment = debtCommitment,
            savingsAndGoalsCommitment = savingsAndGoalsCommitment,
            totalCommitments = totalCommitments,
            spendableAfterCommitments = spendableAfterCommitments,
            spentFromSpendable = totalSpent,
            remainingAfterExpenses = remainingAfterExpenses,
            percentageUsed = percentageUsed,
            isOverPlan = remainingAfterExpenses < 0.0,
            guidance = recoveryPlanGuidance(
                totalIncome = totalIncome,
                spendableAfterCommitments = spendableAfterCommitments,
                remainingAfterExpenses = remainingAfterExpenses,
                unallocatedExtraIncome = extraIncome.unallocatedAmount
            )
        )
    }

    private fun recoveryPlanGuidance(
        totalIncome: Double,
        spendableAfterCommitments: Double,
        remainingAfterExpenses: Double,
        unallocatedExtraIncome: Double
    ): String {
        return when {
            totalIncome <= 0.0 ->
                "Set your monthly budget and add any bonus income so Mini Budget can calculate your real spending room."
            spendableAfterCommitments < 0.0 ->
                "Debt and recovery commitments are higher than income this month. The plan needs a smaller commitment, more income, or a careful adjustment."
            remainingAfterExpenses < 0.0 ->
                "Expenses are above the money left after debt and recovery commitments. Logging this honestly gives you the next recovery action."
            unallocatedExtraIncome > 0.0 ->
                "Some extra income is still unassigned. Giving it a job will make the remaining budget more accurate."
            else ->
                "Expenses are now tracking against income after debt and recovery commitments."
        }
    }

    /**
     * Update Budget for current month
     */
    @RequiresApi(Build.VERSION_CODES.O)
    fun updateBudget(monthId: String, newBudget: Double) {
        viewModelScope.launch {
            try {
                budgetRepository.updateMonthBudget(monthId, newBudget)
                loadDashboard(monthId) // Reload dashboard
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    error = "Failed to update budget: ${e.message}"
                )
            }
        }
    }

    @RequiresApi(Build.VERSION_CODES.O)
    fun updateWeeklyAllowance(amount: Double) {
        viewModelScope.launch {
            try {
                weeklyAllowanceRepository.setCurrentWeekAllowance(amount)
                loadDashboard(_uiState.value.monthId.ifBlank { DateUtils.getCurrentMonthId() })
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    error = "Failed to update weekly allowance: ${e.message}"
                )
            }
        }
    }

    @RequiresApi(Build.VERSION_CODES.O)
    fun saveWeeklyReview(
        wentWell: String,
        challenge: String,
        nextWeekAdjustment: String
    ) {
        viewModelScope.launch {
            try {
                weeklyAllowanceRepository.saveCurrentWeekReview(
                    wentWell = wentWell,
                    challenge = challenge,
                    nextWeekAdjustment = nextWeekAdjustment
                )
                loadDashboard(_uiState.value.monthId.ifBlank { DateUtils.getCurrentMonthId() })
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    error = "Failed to save weekly review: ${e.message}"
                )
            }
        }
    }

    @RequiresApi(Build.VERSION_CODES.O)
    fun updateWeeklyCategoryLimit(categoryId: Long, limitAmount: Double) {
        viewModelScope.launch {
            try {
                weeklyAllowanceRepository.setCurrentWeekCategoryLimit(categoryId, limitAmount)
                loadDashboard(_uiState.value.monthId.ifBlank { DateUtils.getCurrentMonthId() })
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    error = "Failed to update category allowance: ${e.message}"
                )
            }
        }
    }

    @RequiresApi(Build.VERSION_CODES.O)
    fun setRecoveryActionCompleted(actionText: String, isCompleted: Boolean) {
        viewModelScope.launch {
            try {
                weeklyAllowanceRepository.setCurrentWeekRecoveryActionCompleted(actionText, isCompleted)
                loadDashboard(_uiState.value.monthId.ifBlank { DateUtils.getCurrentMonthId() })
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    error = "Failed to update recovery action: ${e.message}"
                )
            }
        }
    }
}
