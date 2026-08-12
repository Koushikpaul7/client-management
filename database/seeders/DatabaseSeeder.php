<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\CustomField;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MailLog;
use App\Models\Order;
use App\Models\OrderCustomValue;
use App\Models\Payment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with comprehensive realistic bulk data.
     */
    public function run(): void
    {
        $today = Carbon::today();

        // 1. Seed Users (Super Admin & Staff Admins)
        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@emmclients.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('SuperAdmin123!'),
                'role' => 'super_admin',
                'status' => 'active',
            ]
        );

        $staffAdmin1 = User::updateOrCreate(
            ['email' => 'sarah.staff@emmclients.com'],
            [
                'name' => 'Sarah Jenkins (Staff)',
                'password' => Hash::make('StaffAdmin123!'),
                'role' => 'staff_admin',
                'status' => 'active',
            ]
        );

        $staffAdmin2 = User::updateOrCreate(
            ['email' => 'mark.staff@emmclients.com'],
            [
                'name' => 'Mark Vance (Staff)',
                'password' => Hash::make('StaffAdmin123!'),
                'role' => 'staff_admin',
                'status' => 'active',
            ]
        );

        // 2. Seed Dynamic Custom Fields
        $fieldIp = CustomField::create([
            'field_label' => 'Server IP Address',
            'field_type' => 'text',
            'is_required' => true,
        ]);

        $fieldPassword = CustomField::create([
            'field_label' => 'cPanel / Root Password',
            'field_type' => 'encrypted_password',
            'is_required' => true,
        ]);

        $fieldPort = CustomField::create([
            'field_label' => 'SSH Port',
            'field_type' => 'number',
            'is_required' => false,
        ]);

        $fieldSsl = CustomField::create([
            'field_label' => 'SSL Type',
            'field_type' => 'select',
            'field_options' => ['Let\'s Encrypt', 'Cloudflare SSL', 'Comodo PositiveSSL', 'Wildcard EV SSL'],
            'is_required' => false,
        ]);

        $fieldDomain = CustomField::create([
            'field_label' => 'Primary Domain Name',
            'field_type' => 'text',
            'is_required' => true,
        ]);

        // 3. Seed 25 Bulk Clients
        $clientData = [
            ['Apex Digital Ltd', 'Robert Fox', 'robert@apexdigital.com', '+880 1711-100200', 'Active', 'Dhaka, Bangladesh'],
            ['NexGen Solutions', 'Emily Watson', 'emily@nexgensolutions.io', '+880 1812-300400', 'Active', 'Chittagong, Bangladesh'],
            ['ByteCraft Studio', 'David Miller', 'david@bytecraft.net', '+880 1913-500600', 'Active', 'Sylhet, Bangladesh'],
            ['CloudNine Hosting', 'Sophia Taylor', 'sophia@cloudnine.org', '+880 1614-700800', 'Active', 'Rajshahi, Bangladesh'],
            ['Starlight Commerce', 'James Anderson', 'james@starlightcom.com', '+880 1715-900100', 'Active', 'Khulna, Bangladesh'],
            ['Vanguard Tech', 'Olivia Martinez', 'olivia@vanguardtech.io', '+880 1816-111222', 'Active', 'Dhaka, Bangladesh'],
            ['Zenith Softworks', 'Daniel Thomas', 'daniel@zenithsoft.com', '+880 1917-333444', 'Active', 'Barisal, Bangladesh'],
            ['Quantum Labs', 'Isabella White', 'isabella@quantumlabs.co', '+880 1618-555666', 'Active', 'Comilla, Bangladesh'],
            ['Horizon Media', 'Alexander Harris', 'alexander@horizonmedia.org', '+880 1719-777888', 'Active', 'Dhaka, Bangladesh'],
            ['BlueSky Ventures', 'Mia Clark', 'mia@blueskyventures.com', '+880 1820-999000', 'Active', 'Chittagong, Bangladesh'],
            ['Pulse Logistics', 'Ethan Lewis', 'ethan@pulselogistics.com', '+880 1921-123123', 'Inactive', 'Dhaka, Bangladesh'],
            ['Orion Enterprise', 'Ava Robinson', 'ava@orionenterprise.io', '+880 1622-456456', 'Suspended', 'Rangpur, Bangladesh'],
            ['Matrix Web Solutions', 'Matthew Walker', 'matthew@matrixweb.net', '+880 1723-789789', 'Active', 'Dhaka, Bangladesh'],
            ['Solstice Interactive', 'Charlotte Hall', 'charlotte@solstice.com', '+880 1824-012012', 'Active', 'Mymensingh, Bangladesh'],
            ['Pinnacle Finance', 'Henry Allen', 'henry@pinnaclefinance.org', '+880 1925-345345', 'Active', 'Dhaka, Bangladesh'],
            ['Aura Branding Agency', 'Amelia Young', 'amelia@aurabranding.com', '+880 1626-678678', 'Active', 'Chittagong, Bangladesh'],
            ['Fusion Cybernetics', 'Lucas Hernandez', 'lucas@fusioncyber.io', '+880 1727-901901', 'Active', 'Dhaka, Bangladesh'],
            ['Titan Infrastructure', 'Harper King', 'harper@titaninfra.com', '+880 1828-234234', 'Active', 'Sylhet, Bangladesh'],
            ['Elysium App Labs', 'Benjamin Wright', 'benjamin@elysiumapps.com', '+880 1929-567567', 'Active', 'Dhaka, Bangladesh'],
            ['Summit Analytics', 'Evelyn Scott', 'evelyn@summitanalytics.co', '+880 1630-890890', 'Active', 'Chittagong, Bangladesh'],
            ['Cascade Cloud', 'Sebastian Green', 'sebastian@cascadecloud.net', '+880 1731-112112', 'Active', 'Dhaka, Bangladesh'],
            ['Radiant Soft', 'Abigail Adams', 'abigail@radiantsoft.com', '+880 1832-334334', 'Active', 'Dhaka, Bangladesh'],
            ['Aether Cyber Security', 'Jack Baker', 'jack@aethersec.io', '+880 1933-556556', 'Active', 'Khulna, Bangladesh'],
            ['Velocity eCommerce', 'Ella Nelson', 'ella@velocityecom.com', '+880 1634-778778', 'Active', 'Dhaka, Bangladesh'],
            ['Nova Systems', 'William Carter', 'william@novasystems.net', '+880 1735-990990', 'Active', 'Chittagong, Bangladesh'],
        ];

        $clients = [];
        foreach ($clientData as $c) {
            $clients[] = Client::create([
                'company_name' => $c[0],
                'name' => $c[1],
                'email' => $c[2],
                'phone' => $c[3],
                'status' => strtolower($c[4]),
                'billing_address' => $c[5],
                'notes' => 'Priority client account managed by Emm Clients Management System.',
            ]);
        }

        // 4. Seed Bulk Orders & Dynamic Custom Values
        $services = [
            ['Enterprise VPS Node Alpha', 'vps', 'monthly', 120.00],
            ['Managed WordPress Shared Hosting', 'shared_hosting', 'yearly', 180.00],
            ['Custom Laravel Portal Development', 'web_dev', 'one_time', 2500.00],
            ['Premium SSL & Domain Renewal (.com)', 'domain', 'yearly', 25.00],
            ['Monthly Core System Maintenance', 'monthly_maintenance', 'monthly', 300.00],
            ['API Gateway & Webhook Integration', 'extra_feature', 'one_time', 450.00],
            ['Dedicated Cloud Server Node Beta', 'vps', 'monthly', 220.00],
            ['High-Speed E-commerce Hosting', 'shared_hosting', 'monthly', 45.00],
        ];

        $orders = [];
        $invoiceCounter = 1001;

        foreach ($clients as $index => $client) {
            // Assign 2 to 3 orders per client
            $numOrders = ($index % 3) + 1;
            for ($o = 0; $o < $numOrders; $o++) {
                $serviceSpec = $services[($index + $o) % count($services)];
                $billingCycle = $serviceSpec[2];
                $amount = $serviceSpec[3];

                // Vary expiry dates: past (expired), near future (expiring_soon), far future (active)
                if ($billingCycle === 'one_time') {
                    $expiryDate = null;
                    $status = 'active';
                } else {
                    $mod = ($index + $o) % 5;
                    if ($mod === 0) {
                        // Expired 10 days ago
                        $expiryDate = $today->copy()->subDays(10);
                        $status = 'expired';
                    } elseif ($mod === 1) {
                        // Expiring in 12 days (expiring_soon)
                        $expiryDate = $today->copy()->addDays(12);
                        $status = 'expiring_soon';
                    } elseif ($mod === 2) {
                        // Expiring in 3 days (expiring_soon)
                        $expiryDate = $today->copy()->addDays(3);
                        $status = 'expiring_soon';
                    } elseif ($mod === 3) {
                        // Suspended 15 days ago
                        $expiryDate = $today->copy()->subDays(15);
                        $status = 'suspended';
                    } else {
                        // Active 180 days in future
                        $expiryDate = $today->copy()->addDays(180);
                        $status = 'active';
                    }
                }

                $order = Order::create([
                    'client_id' => $client->id,
                    'service_name' => $serviceSpec[0].' #'.($o + 1),
                    'service_type' => $serviceSpec[1],
                    'purchase_date' => $today->copy()->subMonths(6),
                    'expiry_date' => $expiryDate,
                    'billing_cycle' => $billingCycle,
                    'amount' => $amount,
                    'status' => $status,
                ]);
                $orders[] = $order;

                // Save Dynamic Custom Values
                OrderCustomValue::create([
                    'order_id' => $order->id,
                    'custom_field_id' => $fieldIp->id,
                    'value' => '192.168.1.'.(10 + $order->id),
                ]);

                OrderCustomValue::create([
                    'order_id' => $order->id,
                    'custom_field_id' => $fieldPassword->id,
                    'value' => Crypt::encryptString('SecretPass#'.$order->id),
                ]);

                OrderCustomValue::create([
                    'order_id' => $order->id,
                    'custom_field_id' => $fieldPort->id,
                    'value' => (string) (2200 + $order->id),
                ]);

                OrderCustomValue::create([
                    'order_id' => $order->id,
                    'custom_field_id' => $fieldSsl->id,
                    'value' => 'Let\'s Encrypt',
                ]);

                OrderCustomValue::create([
                    'order_id' => $order->id,
                    'custom_field_id' => $fieldDomain->id,
                    'value' => strtolower(str_replace(' ', '', $client->company_name)).'.com',
                ]);

                // 5. Create Invoices for Orders
                $invNumber = 'INV-2026-'.sprintf('%04d', $invoiceCounter++);

                $invMod = $invoiceCounter % 4;
                if ($invMod === 0) {
                    $invStatus = 'unpaid';
                    $paidAmount = 0.00;
                    $dueDate = $today->copy()->addDays(14);
                } elseif ($invMod === 1) {
                    $invStatus = 'partially_paid';
                    $paidAmount = round($amount * 0.4, 2);
                    $dueDate = $today->copy()->subDays(3);
                } elseif ($invMod === 2) {
                    $invStatus = 'overdue';
                    $paidAmount = 0.00;
                    $dueDate = $today->copy()->subDays(10);
                } else {
                    $invStatus = 'paid';
                    $paidAmount = $amount;
                    $dueDate = $today->copy()->subDays(20);
                }

                $invoice = Invoice::create([
                    'client_id' => $client->id,
                    'invoice_number' => $invNumber,
                    'total_amount' => $amount,
                    'paid_amount' => $paidAmount,
                    'status' => $invStatus,
                    'due_date' => $dueDate,
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'order_id' => $order->id,
                    'description' => 'Subscription fee for '.$order->service_name,
                    'amount' => $amount,
                ]);

                // 6. Create Payments for Partial & Paid Invoices
                if ($paidAmount > 0) {
                    Payment::create([
                        'invoice_id' => $invoice->id,
                        'amount_paid' => $paidAmount,
                        'payment_date' => $today->copy()->subDays(5),
                        'payment_method' => ($index % 2 === 0) ? 'bank_transfer' : 'credit_card',
                        'transaction_reference' => 'TXN-REF-'.strtoupper(uniqid()),
                        'created_by_user_id' => $superAdmin->id,
                    ]);
                }

                // 7. Create Mail Logs
                MailLog::create([
                    'client_id' => $client->id,
                    'recipient_email' => $client->email,
                    'email_subject' => "Billing Notice for Invoice #{$invNumber}",
                    'mail_type' => ($invStatus === 'overdue') ? 'overdue_bill' : 'expiry_30d',
                    'status' => 'sent',
                    'error_message' => null,
                    'dispatched_at' => $today->copy()->subDays(2),
                ]);
            }

            // 8. Admin Activity Log
            ActivityLogger::log(
                'client_onboarded',
                'Client',
                $client->id,
                ['company_name' => $client->company_name, 'email' => $client->email]
            );
        }

        // Recalculate status for all orders
        app(OrderService::class)->recalculateAllOrders();
    }
}
