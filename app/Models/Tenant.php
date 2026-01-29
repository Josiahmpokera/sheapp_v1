<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Tenant
 * 
 * @property string $id
 * @property string $business_name
 * @property string|null $business_type
 * @property string $subscription_tier
 * @property string|null $tin_number
 * @property string|null $vrn_number
 * @property string|null $license_number
 * @property string $phone_number
 * @property string|null $email
 * @property bool $is_active
 * @property Carbon|null $subscription_expires_at
 * @property bool $offline_mode_enabled
 * @property string $sync_status
 * @property array|null $allowed_login_methods
 * @property string|null $default_lock_method
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|AuditLog[] $audit_logs
 * @property Collection|BankConnection[] $bank_connections
 * @property Collection|BusinessCreditProfile[] $business_credit_profiles
 * @property Collection|CashFlowSummary[] $cash_flow_summaries
 * @property Collection|CommunityAlert[] $community_alerts
 * @property Collection|CreditTerm[] $credit_terms
 * @property Collection|Customer[] $customers
 * @property Collection|ErrorLog[] $error_logs
 * @property Collection|ExpenseCategory[] $expense_categories
 * @property Collection|Expense[] $expenses
 * @property Collection|GroupPurchaseParticipant[] $group_purchase_participants
 * @property Collection|GroupPurchase[] $group_purchases
 * @property Collection|LoanApplication[] $loan_applications
 * @property Collection|LoyaltyReward[] $loyalty_rewards
 * @property Collection|MobileMoneyReconciliation[] $mobile_money_reconciliations
 * @property Collection|NetworkInventoryShare[] $network_inventory_shares
 * @property Collection|NetworkMember[] $network_members
 * @property Collection|NotificationTemplate[] $notification_templates
 * @property Collection|Notification[] $notifications
 * @property Collection|PaymentMethod[] $payment_methods
 * @property Collection|ProductBorrowing[] $product_borrowings
 * @property Collection|ProductCategory[] $product_categories
 * @property Collection|Product[] $products
 * @property Collection|PurchaseOrder[] $purchase_orders
 * @property Collection|Sale[] $sales
 * @property Collection|Store[] $stores
 * @property Collection|SubscriptionHistory[] $subscription_histories
 * @property Collection|Supplier[] $suppliers
 * @property Collection|TaxReport[] $tax_reports
 * @property Collection|TraConfiguration[] $tra_configurations
 * @property Collection|TraSubmission[] $tra_submissions
 * @property Collection|TransactionFee[] $transaction_fees
 * @property Collection|User[] $users
 * @property Collection|WhatsappConversation[] $whatsapp_conversations
 *
 * @package App\Models
 */
class Tenant extends Model
{
	use HasUuids;

	protected $table = 'tenants';
	public $incrementing = false;
	protected $keyType = 'string';

	protected $casts = [
		'is_active' => 'bool',
		'subscription_expires_at' => 'datetime',
		'offline_mode_enabled' => 'bool',
		'allowed_login_methods' => 'json'
	];

	protected $fillable = [
		'business_name',
		'business_type',
		'subscription_tier',
		'tin_number',
		'vrn_number',
		'license_number',
		'phone_number',
		'email',
		'is_active',
		'subscription_expires_at',
		'offline_mode_enabled',
		'sync_status',
		'allowed_login_methods',
		'default_lock_method'
	];

	public function audit_logs()
	{
		return $this->hasMany(AuditLog::class);
	}

	public function bank_connections()
	{
		return $this->hasMany(BankConnection::class);
	}

	public function business_credit_profiles()
	{
		return $this->hasMany(BusinessCreditProfile::class);
	}

	public function cash_flow_summaries()
	{
		return $this->hasMany(CashFlowSummary::class);
	}

	public function community_alerts()
	{
		return $this->hasMany(CommunityAlert::class, 'posted_by_tenant_id');
	}

	public function credit_terms()
	{
		return $this->hasMany(CreditTerm::class);
	}

	public function customers()
	{
		return $this->hasMany(Customer::class);
	}

	public function error_logs()
	{
		return $this->hasMany(ErrorLog::class);
	}

	public function expense_categories()
	{
		return $this->hasMany(ExpenseCategory::class);
	}

	public function expenses()
	{
		return $this->hasMany(Expense::class);
	}

	public function group_purchase_participants()
	{
		return $this->hasMany(GroupPurchaseParticipant::class, 'participant_tenant_id');
	}

	public function group_purchases()
	{
		return $this->hasMany(GroupPurchase::class, 'organizer_tenant_id');
	}

	public function loan_applications()
	{
		return $this->hasMany(LoanApplication::class);
	}

	public function loyalty_rewards()
	{
		return $this->hasMany(LoyaltyReward::class);
	}

	public function mobile_money_reconciliations()
	{
		return $this->hasMany(MobileMoneyReconciliation::class);
	}

	public function network_inventory_shares()
	{
		return $this->hasMany(NetworkInventoryShare::class, 'owner_tenant_id');
	}

	public function network_members()
	{
		return $this->hasMany(NetworkMember::class);
	}

	public function notification_templates()
	{
		return $this->hasMany(NotificationTemplate::class);
	}

	public function notifications()
	{
		return $this->hasMany(Notification::class);
	}

	public function payment_methods()
	{
		return $this->hasMany(PaymentMethod::class);
	}

	public function product_borrowings()
	{
		return $this->hasMany(ProductBorrowing::class, 'lender_tenant_id');
	}

	public function product_categories()
	{
		return $this->hasMany(ProductCategory::class);
	}

	public function products()
	{
		return $this->hasMany(Product::class);
	}

	public function purchase_orders()
	{
		return $this->hasMany(PurchaseOrder::class);
	}

	public function sales()
	{
		return $this->hasMany(Sale::class);
	}

	public function stores()
	{
		return $this->hasMany(Store::class);
	}

	public function subscription_histories()
	{
		return $this->hasMany(SubscriptionHistory::class);
	}

	public function suppliers()
	{
		return $this->hasMany(Supplier::class);
	}

	public function tax_reports()
	{
		return $this->hasMany(TaxReport::class);
	}

	public function tra_configurations()
	{
		return $this->hasMany(TraConfiguration::class);
	}

	public function tra_submissions()
	{
		return $this->hasMany(TraSubmission::class);
	}

	public function transaction_fees()
	{
		return $this->hasMany(TransactionFee::class);
	}

	public function users()
	{
		return $this->hasMany(User::class);
	}

	public function whatsapp_conversations()
	{
		return $this->hasMany(WhatsappConversation::class);
	}
}
