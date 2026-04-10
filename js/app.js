// js/app.js

const app = {
    currentCategoryList: [], // Cache categories

    init() {
        // Setup dates
        document.getElementById('date').valueAsDate = new Date();
        document.getElementById('filter-month').value = new Date().toISOString().slice(0, 7);
        
        // Listeners
        document.getElementById('expense-form').addEventListener('submit', this.handleExpenseSubmit.bind(this));
        
        // Initial Loads
        this.loadDashboard();
        this.loadAllTransactions();
        this.loadBudgetsView();
        this.loadLatestInsights();
    },

    switchView(viewId) {
        document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
        document.querySelectorAll('.nav-item').forEach(v => v.classList.remove('active'));
        
        document.getElementById('view-' + viewId).classList.add('active');
        document.querySelector(`.nav-item[data-view="${viewId}"]`).classList.add('active');
        
        const titles = {
            'dashboard': { t: 'Overview', d: "Welcome back! Here's your financial summary." },
            'transactions': { t: 'Transactions', d: "Browse and filter all history." },
            'budgets': { t: 'Budgets', d: "Set and manage monthly limits." },
        };
        
        document.getElementById('page-title').innerText = titles[viewId].t;
        document.getElementById('page-desc').innerText = titles[viewId].d;
    },

    async handleResponse(response) {
        const isJson = response.headers.get('content-type')?.includes('application/json');
        const data = isJson ? await response.json() : await response.text();
        
        if (!response.ok) {
            const error = data.error || 'Something went wrong';
            this.showToast(error, 'error');
            throw new Error(error);
        }
        return data;
    },

    showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        
        let icon = 'ph-check-circle';
        if(type==='error') icon = 'ph-warning-circle';
        if(type==='warning') icon = 'ph-warning';

        toast.innerHTML = `<i class="ph-fill ${icon}" style="font-size:1.5rem"></i> <span>${message}</span>`;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideIn 0.3s ease reverse forwards';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    },

    openModal() {
        document.getElementById('expense-modal').classList.add('active');
    },

    closeModal() {
        document.getElementById('expense-modal').classList.remove('active');
        document.getElementById('expense-form').reset();
        document.getElementById('date').valueAsDate = new Date();
    },

    async loadDashboard() {
        try {
            const res = await fetch('api/dashboard.php');
            const data = await this.handleResponse(res);
            
            // Stats
            document.getElementById('monthly-total').innerText = data.monthly_total.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            document.getElementById('projected-total').innerText = data.projected_total.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            
            // Categories Dropdown
            const catSelect = document.getElementById('category');
            const currentSelected = catSelect.value;
            catSelect.innerHTML = '<option value="">Select Category</option>';
            data.categories.forEach(c => {
                const selected = (c.id == currentSelected) ? 'selected' : '';
                catSelect.innerHTML += `<option value="${c.id}" ${selected}>${c.name}</option>`;
            });

            // Budgets HTML
            const bCont = document.getElementById('budgets-container');
            bCont.innerHTML = '';
            data.budgets.forEach(b => {
                const percent = Math.min((b.current_spend / b.budget_limit) * 100, 100);
                
                let fillColor = '#10b981'; // Green
                if (percent >= 80) fillColor = '#f59e0b'; // Warn
                if (percent >= 100) fillColor = '#ef4444'; // Danger

                bCont.innerHTML += `
                    <div class="budget-item">
                        <div class="budget-info">
                            <span style="display:flex; align-items:center;">
                                <span class="badge-dot" style="background:${b.color}"></span> ${b.name}
                            </span>
                            <span style="color:var(--text-muted)">₹${parseFloat(b.current_spend).toLocaleString('en-IN')} / ₹${parseFloat(b.budget_limit).toLocaleString('en-IN')}</span>
                        </div>
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" style="width: ${percent}%; background: ${fillColor}"></div>
                        </div>
                    </div>
                `;
            });

            if (typeof renderCharts === 'function') {
                renderCharts(data.category_breakdown, data.spending_trend);
            }

        } catch (e) { console.error(e); }
    },

    async loadAllTransactions() {
        const month = document.getElementById('filter-month').value;
        try {
            const res = await fetch('api/expenses.php');
            const expenses = await this.handleResponse(res);
            
            const tbody = document.getElementById('all-transactions-tbody');
            tbody.innerHTML = '';
            
            const filtered = expenses.filter(e => e.expense_date.startsWith(month));
            
            if(filtered.length === 0){
                tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;color:var(--text-muted);">No transactions found for this month</td></tr>`;
                return;
            }

            filtered.forEach(e => {
                tbody.innerHTML += `
                    <tr>
                        <td>${new Date(e.expense_date).toLocaleDateString('en-IN', {month:'short', day:'numeric'})}</td>
                        <td>
                            <span class="badge">
                                <span class="badge-dot" style="background:${e.color}"></span>${e.category}
                            </span>
                        </td>
                        <td>${e.note || '-'}</td>
                        <td style="font-weight: 500;">₹${parseFloat(e.amount).toLocaleString('en-IN')}</td>
                        <td>
                            <button class="btn-icon" onclick="app.deleteExpense(${e.id})" title="Delete">
                                <i class="ph ph-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
        } catch (e) { console.error(e); }
    },

    async loadBudgetsView() {
        try {
            const res = await fetch('api/budgets.php');
            const sections = await this.handleResponse(res);
            const container = document.getElementById('budget-edit-list');
            container.innerHTML = '';

            sections.forEach(s => {
                container.innerHTML += `
                    <div class="form-group" style="display:flex; justify-content:space-between; align-items:flex-end;">
                        <div style="flex:1; margin-right:1rem;">
                            <label>${s.name} Limit (₹)</label>
                            <input type="number" id="budget-input-${s.category_id}" value="${s.amount}" class="form-control">
                        </div>
                        <button class="btn-primary" onclick="app.saveBudget(${s.category_id})" style="padding:0.75rem 1rem;">Update</button>
                    </div>
                `;
            });
        } catch (e) { console.error(e); }
    },

    async saveBudget(category_id) {
        const amount = document.getElementById(`budget-input-${category_id}`).value;
        try {
            const res = await fetch('api/budgets.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ category_id, amount })
            });
            await this.handleResponse(res);
            this.showToast('Budget successfully updated');
            this.loadDashboard(); // sync progress bars
        } catch (error) {}
    },

    async handleExpenseSubmit(e) {
        e.preventDefault();
        
        const payload = {
            category_id: document.getElementById('category').value,
            amount: document.getElementById('amount').value,
            expense_date: document.getElementById('date').value,
            note: document.getElementById('note').value
        };

        try {
            const res = await fetch('api/expenses.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await this.handleResponse(res);
            
            this.showToast('Expense added successfully');
            if (data.warning) {
                this.showToast(data.warning, 'warning');
            }
            
            this.closeModal();
            this.loadDashboard(); 
            this.loadAllTransactions();
            
        } catch (error) { }
    },

    async deleteExpense(id) {
        if (!confirm('Are you sure you want to delete this expense?')) return;
        
        try {
            const res = await fetch('api/expenses.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            await this.handleResponse(res);
            
            this.showToast('Expense deleted');
            this.loadDashboard();
            this.loadAllTransactions();
        } catch (error) { }
    },

    async loadLatestInsights() {
        try {
            const res = await fetch('api/insights.php?action=get');
            const data = await this.handleResponse(res);
            this.renderInsightsTokens(data.insights);
        } catch (e) { }
    },

    async generateInsights() {
        const list = document.getElementById('insights-list');
        list.innerHTML = `<li><i class="ph ph-spinner ph-spin"></i> Analyzing your spending patterns...</li>`;
        
        try {
            const res = await fetch('api/insights.php?action=generate');
            const data = await this.handleResponse(res);
            this.showToast('AI Insights updated!');
            this.renderInsightsTokens(data.insights);
        } catch (e) {
            list.innerHTML = `<li style="color:var(--danger)">Failed to generate insights. Ensure Claude API key is set.</li>`;
        }
    },

    renderInsightsTokens(text) {
        if (!text || text.includes("Refresh")) {
             document.getElementById('insights-list').innerHTML = `<li>${text || "No insights found."}</li>`;
             return;
        }

        const lines = text.split('\n').filter(l => l.trim().length > 0);
        let html = '';
        lines.forEach(l => {
            const cleaned = l.replace(/^[-*•]\s*/, '');
            if (cleaned) {
                html += `<li>${cleaned}</li>`;
            }
        });
        document.getElementById('insights-list').innerHTML = html;
    }
};

document.addEventListener('DOMContentLoaded', () => app.init());
