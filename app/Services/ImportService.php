<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportService
{
    /**
     * Import customers from Excel/CSV
     * Auto-creates: Areas, Users
     */
    public function importCustomers(UploadedFile $file): array
    {
        $data = $this->readFile($file);
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            try {
                $rowNumber = $index + 2; // +2 because index starts at 0 and we skip header

                // Get or create area by name - if area name provided, find existing or create new, then get its ID
                $areaId = null;
                if (!empty($row['area'] ?? null)) {
                    $area = Area::firstOrCreate(
                        ['name' => trim($row['area'])],
                        ['name' => trim($row['area'])]
                    );
                    $areaId = $area->id;
                }

                // Get or create user
                $email = $row['email'] ?? null;
                $loginId = $row['login_id'] ?? $email;

                if (!$email && !$loginId) {
                    $errors[] = "Row {$rowNumber}: Email or Login ID is required";
                    continue;
                }

                $user = User::where('email', $email)
                    ->orWhere('login_id', $loginId)
                    ->first();

                if ($user) {
                    // Update existing user
                    $user->update([
                        'name' => $row['name'] ?? $user->name,
                        'email' => $email ?? $user->email,
                        'login_id' => $loginId ?? $user->login_id,
                        'nic' => $row['nic'] ?? $user->nic,
                        'phone' => $row['phone'] ?? $user->phone,
                        'alternative_phone' => $row['alternative_phone'] ?? $user->alternative_phone,
                        'address' => $row['address'] ?? $user->address,
                        'area' => $areaId ?? $user->area,
                    ]);

                    // Update or create customer
                    $customer = $user->customer;
                    if ($customer) {
                        $customer->update([
                            'fee_amount' => $row['fee_amount'] ?? $customer->fee_amount,
                            'payment_date' => $row['payment_date'] ?? $customer->payment_date,
                            'panel_id' => $row['panel_id'] ?? $customer->panel_id,
                            'panel_password' => $row['panel_password'] ?? $customer->panel_password,
                        ]);
                        $updated++;
                    } else {
                        $user->customer()->create([
                            'fee_amount' => $row['fee_amount'] ?? 0,
                            'payment_date' => $row['payment_date'] ?? null,
                            'panel_id' => $row['panel_id'] ?? null,
                            'panel_password' => $row['panel_password'] ?? null,
                        ]);
                        $created++;
                    }
                } else {
                    // Create new user
                    // Generate unique NIC if not provided (required field)
                    $nic = $row['nic'] ?? null;
                    if (empty($nic)) {
                        // Generate a short unique NIC (max 15 chars)
                        $nic = $this->generateTempNic($email ?? $loginId);
                    }
                    
                    $user = User::create([
                        'name' => $row['name'] ?? 'Customer',
                        'email' => $email,
                        'login_id' => $loginId,
                        'password' => Hash::make($row['password'] ?? 'password123'),
                        'nic' => $nic,
                        'phone' => $row['phone'] ?? null,
                        'alternative_phone' => $row['alternative_phone'] ?? null,
                        'address' => $row['address'] ?? null,
                        'area' => $areaId, // Store area ID
                        'current_role' => 'customer',
                        'status' => $row['status'] ?? 'active',
                    ]);

                    // Create customer
                    $user->customer()->create([
                        'fee_amount' => $row['fee_amount'] ?? 0,
                        'payment_date' => $row['payment_date'] ?? null,
                        'panel_id' => $row['panel_id'] ?? null,
                        'panel_password' => $row['panel_password'] ?? null,
                    ]);

                    $created++;
                }
            } catch (\Exception $e) {
                $errors[] = "Row {$rowNumber}: " . $e->getMessage();
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }

    /**
     * Import subscriptions from Excel/CSV
     * Auto-creates: Customers, Packages, Users (supervisor)
     */
    public function importSubscriptions(UploadedFile $file): array
    {
        $data = $this->readFile($file);
        $created = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            try {
                $rowNumber = $index + 2;

                // Get or create customer by email or login_id - if not found, create new customer
                $customerEmail = $row['customer_email'] ?? $row['email'] ?? null;
                $customerLoginId = $row['customer_login_id'] ?? $row['login_id'] ?? null;

                if (!$customerEmail && !$customerLoginId) {
                    $errors[] = "Row {$rowNumber}: Customer email or login_id is required";
                    continue;
                }

                $user = User::where('email', $customerEmail)
                    ->orWhere('login_id', $customerLoginId)
                    ->first();

                if (!$user) {
                    // Create new user and customer if not found
                    // Generate unique NIC if not provided (required field)
                    $nic = $row['customer_nic'] ?? $row['nic'] ?? null;
                    if (empty($nic)) {
                        // Generate a short unique NIC (max 15 chars)
                        $nic = $this->generateTempNic($customerEmail ?? $customerLoginId);
                    }
                    
                    $user = User::create([
                        'name' => $row['customer_name'] ?? $customerEmail ?? $customerLoginId,
                        'email' => $customerEmail,
                        'login_id' => $customerLoginId ?? $customerEmail,
                        'password' => Hash::make('password123'),
                        'nic' => $nic,
                        'phone' => $row['customer_phone'] ?? $row['phone'] ?? '',
                        'current_role' => 'customer',
                        'status' => 'active',
                    ]);
                    $customer = $user->customer()->create([
                        'fee_amount' => 0,
                        'payment_date' => null,
                    ]);
                } else {
                    // Ensure customer record exists
                    $customer = $user->customer;
                    if (!$customer) {
                        $customer = $user->customer()->create([
                            'fee_amount' => 0,
                            'payment_date' => null,
                        ]);
                    }
                }

                // Get or create package
                $packageName = $row['package_name'] ?? null;
                if (!$packageName) {
                    $errors[] = "Row {$rowNumber}: Package name is required";
                    continue;
                }

                $packageCompanyName = trim($row['package_company_name'] ?? $row['company_name'] ?? '');
                if (empty($packageCompanyName)) {
                    $errors[] = "Row {$rowNumber}: Package company name is required";
                    continue;
                }

                $package = Package::firstOrCreate(
                    ['name' => trim($packageName)],
                    [
                        'company_name' => $packageCompanyName,
                        'name' => trim($packageName),
                        'description' => $row['package_description'] ?? null,
                        'speed' => $row['package_speed'] ?? null,
                        'purchase_price' => $row['package_purchase_price'] ?? 0,
                        'sale_price' => $row['package_sale_price'] ?? 0,
                        'is_active' => true,
                    ]
                );

                // Get or create supervisor (employee) by email - if not found, create new employee
                $supervisorEmail = $row['supervisor_email'] ?? null;
                $supervisor = null;
                if ($supervisorEmail) {
                    $supervisorUser = User::where('email', $supervisorEmail)->first();
                    if (!$supervisorUser) {
                        // Create new user and employee if not found
                        // Generate unique NIC if not provided (required field)
                        $supervisorNic = $row['supervisor_nic'] ?? $row['nic'] ?? null;
                        if (empty($supervisorNic)) {
                            // Generate a short unique NIC (max 15 chars)
                            $supervisorNic = $this->generateTempNic($supervisorEmail);
                        }
                        
                        $supervisorUser = User::create([
                            'name' => $row['supervisor_name'] ?? $supervisorEmail,
                            'email' => $supervisorEmail,
                            'login_id' => $supervisorEmail,
                            'password' => Hash::make('password123'),
                            'nic' => $supervisorNic,
                            'phone' => $row['supervisor_phone'] ?? $row['phone'] ?? '',
                            'current_role' => 'employee',
                            'status' => 'active',
                        ]);
                        $supervisorUser->employee()->create([
                            'designation' => 'supervisor',
                        ]);
                    } else {
                        // Ensure employee record exists
                        if (!$supervisorUser->employee) {
                            $supervisorUser->employee()->create([
                                'designation' => 'supervisor',
                            ]);
                        }
                    }
                    $supervisor = $supervisorUser;
                }

                // Create subscription
                Subscription::create([
                    'customer_id' => $customer->id,
                    'package_id' => $package->id,
                    'supervisor_id' => $supervisor?->id,
                    'start_date' => $row['start_date'] ?? now(),
                    'end_date' => $row['end_date'] ?? null,
                    'status' => $row['status'] ?? 'active',
                    'package_snapshot' => [
                        'name' => $package->name,
                        'sale_price' => $package->sale_price,
                        'purchase_price' => $package->purchase_price,
                        'speed' => $package->speed,
                    ],
                ]);

                $created++;
            } catch (\Exception $e) {
                $errors[] = "Row {$rowNumber}: " . $e->getMessage();
            }
        }

        return [
            'created' => $created,
            'errors' => $errors,
        ];
    }

    /**
     * Import payments from Excel/CSV
     * Auto-creates: Customers, Employees, Subscriptions
     */
    public function importPayments(UploadedFile $file): array
    {
        $data = $this->readFile($file);
        $created = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            try {
                $rowNumber = $index + 2;

                // Get or create customer by email or login_id - if not found, create new customer
                $customerEmail = $row['customer_email'] ?? $row['email'] ?? null;
                $customerLoginId = $row['customer_login_id'] ?? $row['login_id'] ?? null;

                if (!$customerEmail && !$customerLoginId) {
                    $errors[] = "Row {$rowNumber}: Customer email or login_id is required";
                    continue;
                }

                $user = User::where('email', $customerEmail)
                    ->orWhere('login_id', $customerLoginId)
                    ->first();

                if (!$user) {
                    // Create new user and customer if not found
                    // Generate unique NIC if not provided (required field)
                    $nic = $row['customer_nic'] ?? $row['nic'] ?? null;
                    if (empty($nic)) {
                        // Generate a short unique NIC (max 15 chars)
                        $nic = $this->generateTempNic($customerEmail ?? $customerLoginId);
                    }
                    
                    $user = User::create([
                        'name' => $row['customer_name'] ?? $customerEmail ?? $customerLoginId,
                        'email' => $customerEmail,
                        'login_id' => $customerLoginId ?? $customerEmail,
                        'password' => Hash::make('password123'),
                        'nic' => $nic,
                        'phone' => $row['customer_phone'] ?? $row['phone'] ?? '',
                        'current_role' => 'customer',
                        'status' => 'active',
                    ]);
                    $customer = $user->customer()->create([
                        'fee_amount' => 0,
                        'payment_date' => null,
                    ]);
                } else {
                    // Ensure customer record exists
                    $customer = $user->customer;
                    if (!$customer) {
                        $customer = $user->customer()->create([
                            'fee_amount' => 0,
                            'payment_date' => null,
                        ]);
                    }
                }

                // Get or create employee (collector) by email - if not found, create new employee
                $employeeEmail = $row['employee_email'] ?? $row['collector_email'] ?? null;
                $employee = null;
                if ($employeeEmail) {
                    $employeeUser = User::where('email', $employeeEmail)->first();
                    if (!$employeeUser) {
                        // Create new user and employee if not found
                        // Generate unique NIC if not provided (required field)
                        $employeeNic = $row['employee_nic'] ?? $row['collector_nic'] ?? $row['nic'] ?? null;
                        if (empty($employeeNic)) {
                            // Generate a short unique NIC (max 15 chars)
                            $employeeNic = $this->generateTempNic($employeeEmail);
                        }
                        
                        $employeeUser = User::create([
                            'name' => $row['employee_name'] ?? $row['collector_name'] ?? $employeeEmail,
                            'email' => $employeeEmail,
                            'login_id' => $employeeEmail,
                            'password' => Hash::make('password123'),
                            'nic' => $employeeNic,
                            'phone' => $row['employee_phone'] ?? $row['collector_phone'] ?? $row['phone'] ?? '',
                            'current_role' => 'employee',
                            'status' => 'active',
                        ]);
                        $employee = $employeeUser->employee()->create([
                            'designation' => 'collector',
                        ]);
                    } else {
                        // Ensure employee record exists
                        if (!$employeeUser->employee) {
                            $employee = $employeeUser->employee()->create([
                                'designation' => 'collector',
                            ]);
                        } else {
                            $employee = $employeeUser->employee;
                        }
                    }
                }

                // Get subscription if provided (by ID or find by customer + package)
                $subscriptionId = $row['subscription_id'] ?? null;
                $subscription = null;
                if ($subscriptionId) {
                    $subscription = Subscription::find($subscriptionId);
                }

                // Create payment
                Payment::create([
                    'customer_id' => $customer->id,
                    'employee_id' => $employee?->id,
                    'subscription_id' => $subscription?->id,
                    'amount' => $row['amount'] ?? 0,
                    'balance_after' => $row['balance_after'] ?? null,
                    'discount' => $row['discount'] ?? 0,
                    'late_fee' => $row['late_fee'] ?? 0,
                    'slip_no' => $row['slip_no'] ?? null,
                    'pay_date' => $row['pay_date'] ?? now(),
                ]);

                $created++;
            } catch (\Exception $e) {
                $errors[] = "Row {$rowNumber}: " . $e->getMessage();
            }
        }

        return [
            'created' => $created,
            'errors' => $errors,
        ];
    }

    /**
     * Import areas from Excel/CSV
     */
    public function importAreas(UploadedFile $file): array
    {
        $data = $this->readFile($file);
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            try {
                $rowNumber = $index + 2;

                $areaName = $row['name'] ?? $row['area'] ?? null;
                if (!$areaName) {
                    $errors[] = "Row {$rowNumber}: Area name is required";
                    continue;
                }

                $parentAreaName = $row['parent_area'] ?? null;
                $parentArea = null;
                if ($parentAreaName) {
                    $parentArea = Area::firstOrCreate(
                        ['name' => trim($parentAreaName)],
                        ['name' => trim($parentAreaName)]
                    );
                }

                $area = Area::updateOrCreate(
                    ['name' => trim($areaName)],
                    [
                        'name' => trim($areaName),
                        'parent_area_id' => $parentArea?->id,
                        'coverage_map' => $row['coverage_map'] ?? null,
                    ]
                );

                if ($area->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }
            } catch (\Exception $e) {
                $errors[] = "Row {$rowNumber}: " . $e->getMessage();
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }

    /**
     * Import packages from Excel/CSV
     */
    public function importPackages(UploadedFile $file): array
    {
        $data = $this->readFile($file);
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            try {
                $rowNumber = $index + 2;

                $packageName = $row['name'] ?? null;
                if (!$packageName) {
                    $errors[] = "Row {$rowNumber}: Package name is required";
                    continue;
                }

                $companyName = trim($row['company_name'] ?? '');
                if (empty($companyName)) {
                    $errors[] = "Row {$rowNumber}: Company name is required";
                    continue;
                }

                $package = Package::updateOrCreate(
                    ['name' => trim($packageName)],
                    [
                        'company_name' => $companyName,
                        'name' => trim($packageName),
                        'description' => $row['description'] ?? null,
                        'speed' => $row['speed'] ?? null,
                        'purchase_price' => $row['purchase_price'] ?? 0,
                        'sale_price' => $row['sale_price'] ?? 0,
                        'is_active' => isset($row['is_active']) ? (bool)$row['is_active'] : true,
                    ]
                );

                if ($package->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }
            } catch (\Exception $e) {
                $errors[] = "Row {$rowNumber}: " . $e->getMessage();
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }

    /**
     * Import employees from Excel/CSV
     * Auto-creates: Areas, Users
     */
    public function importEmployees(UploadedFile $file): array
    {
        $data = $this->readFile($file);
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            try {
                $rowNumber = $index + 2;

                // Get or create area by name - if area name provided, find existing or create new, then get its ID
                $areaId = null;
                if (!empty($row['area'] ?? null)) {
                    $area = Area::firstOrCreate(
                        ['name' => trim($row['area'])],
                        ['name' => trim($row['area'])]
                    );
                    $areaId = $area->id;
                }

                // Get or create user
                $email = $row['email'] ?? null;
                $loginId = $row['login_id'] ?? $email;

                if (!$email && !$loginId) {
                    $errors[] = "Row {$rowNumber}: Email or Login ID is required";
                    continue;
                }

                $user = User::where('email', $email)
                    ->orWhere('login_id', $loginId)
                    ->first();

                if ($user) {
                    // Update existing user
                    $user->update([
                        'name' => $row['name'] ?? $user->name,
                        'email' => $email ?? $user->email,
                        'login_id' => $loginId ?? $user->login_id,
                        'nic' => $row['nic'] ?? $user->nic,
                        'phone' => $row['phone'] ?? $user->phone,
                        'alternative_phone' => $row['alternative_phone'] ?? $user->alternative_phone,
                        'address' => $row['address'] ?? $user->address,
                        'area' => $areaId ?? $user->area,
                    ]);

                    // Update or create employee
                    $employee = $user->employee;
                    if ($employee) {
                        $employee->update([
                            'designation' => $row['designation'] ?? $employee->designation,
                        ]);
                        $updated++;
                    } else {
                        $user->employee()->create([
                            'designation' => $row['designation'] ?? 'employee',
                        ]);
                        $created++;
                    }
                } else {
                    // Create new user
                    // Generate unique NIC if not provided (required field)
                    $nic = $row['nic'] ?? null;
                    if (empty($nic)) {
                        // Generate a short unique NIC (max 15 chars)
                        $nic = $this->generateTempNic($email ?? $loginId);
                    }
                    
                    $user = User::create([
                        'name' => $row['name'] ?? 'Employee',
                        'email' => $email,
                        'login_id' => $loginId,
                        'password' => Hash::make($row['password'] ?? 'password123'),
                        'nic' => $nic,
                        'phone' => $row['phone'] ?? null,
                        'alternative_phone' => $row['alternative_phone'] ?? null,
                        'address' => $row['address'] ?? null,
                        'area' => $areaId, // Store area ID
                        'current_role' => $row['designation'] ?? 'employee',
                        'status' => $row['status'] ?? 'active',
                    ]);

                    // Create employee
                    $employee = $user->employee()->create([
                        'designation' => $row['designation'] ?? 'employee',
                    ]);

                    $created++;
                }
            } catch (\Exception $e) {
                $errors[] = "Row {$rowNumber}: " . $e->getMessage();
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }

    /**
     * Validate and preview file without importing
     * Returns preview data with validation errors
     */
    public function validateAndPreview(UploadedFile $file, string $module): array
    {
        $data = $this->readFile($file);
        $errors = [];
        $rowErrors = [];
        $requiredFields = $this->getRequiredFields($module);
        $headers = $this->getTemplateHeaders($module);
        
        // Check if headers are present
        if (empty($data)) {
            return [
                'valid' => false,
                'errors' => ['File is empty or invalid'],
                'preview' => [],
                'rowErrors' => [],
            ];
        }
        
        // Get actual headers from first row (if available)
        $firstRow = $data[0] ?? [];
        $actualHeaders = array_keys($firstRow);
        
        // Check for missing required columns
        $missingColumns = [];
        foreach ($requiredFields as $field) {
            $found = false;
            foreach ($actualHeaders as $header) {
                if (strtolower(trim($header)) === strtolower(trim($field))) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $missingColumns[] = $field;
            }
        }
        
        if (!empty($missingColumns)) {
            $errors[] = "Missing required columns: " . implode(', ', $missingColumns);
        }
        
        // Validate each row
        foreach ($data as $index => $row) {
            $rowNumber = $index + 2; // +2 because index starts at 0 and we skip header
            $rowError = [];
            
            // Validate required fields for this module
            foreach ($requiredFields as $field) {
                $value = $this->getFieldValue($row, $field);
                if (empty($value) && $value !== '0') {
                    $rowError[] = "Missing required field: {$field}";
                }
            }
            
            // Module-specific validation
            $moduleErrors = $this->validateRow($row, $module, $rowNumber);
            $rowError = array_merge($rowError, $moduleErrors);
            
            if (!empty($rowError)) {
                $rowErrors[$rowNumber] = $rowError;
                $errors = array_merge($errors, array_map(fn($err) => "Row {$rowNumber}: {$err}", $rowError));
            }
        }
        
        // Limit preview to first 50 rows
        $preview = array_slice($data, 0, 50);
        
        return [
            'valid' => empty($errors),
            'errors' => array_unique($errors),
            'preview' => $preview,
            'rowErrors' => $rowErrors,
            'totalRows' => count($data),
            'headers' => $headers,
        ];
    }
    
    /**
     * Get required fields for a module
     * Note: Some fields are "at least one required" (like email OR login_id)
     * These are handled in validateRow() method
     */
    protected function getRequiredFields(string $module): array
    {
        return match ($module) {
            'customers' => [], // email OR login_id is required, handled in validateRow
            'subscriptions' => ['package_name'], // package_name is always required
            'payments' => [], // customer_email OR customer_login_id required, handled in validateRow
            'areas' => ['name'],
            'packages' => ['name', 'company_name'],
            'employees' => [], // email OR login_id required, handled in validateRow
            default => [],
        };
    }
    
    /**
     * Get field value from row with multiple possible keys
     */
    protected function getFieldValue(array $row, string $field): ?string
    {
        // Try exact match first
        if (isset($row[$field])) {
            $value = $row[$field];
            return is_string($value) ? trim($value) : (string)$value;
        }
        
        // Try case-insensitive match
        foreach ($row as $key => $value) {
            if (strtolower(trim($key)) === strtolower(trim($field))) {
                return is_string($value) ? trim($value) : (string)$value;
            }
        }
        
        return null;
    }
    
    /**
     * Validate a single row based on module
     */
    protected function validateRow(array $row, string $module, int $rowNumber): array
    {
        $errors = [];
        
        switch ($module) {
            case 'customers':
                $email = $this->getFieldValue($row, 'email');
                $loginId = $this->getFieldValue($row, 'login_id');
                if (empty($email) && empty($loginId)) {
                    $errors[] = "Email or Login ID is required";
                }
                break;
                
            case 'subscriptions':
                $customerEmail = $this->getFieldValue($row, 'customer_email') ?? $this->getFieldValue($row, 'email');
                $customerLoginId = $this->getFieldValue($row, 'customer_login_id') ?? $this->getFieldValue($row, 'login_id');
                if (empty($customerEmail) && empty($customerLoginId)) {
                    $errors[] = "Customer email or login_id is required";
                }
                if (empty($this->getFieldValue($row, 'package_name'))) {
                    $errors[] = "Package name is required";
                }
                $companyName = $this->getFieldValue($row, 'package_company_name') ?? $this->getFieldValue($row, 'company_name');
                if (empty($companyName)) {
                    $errors[] = "Package company name is required";
                }
                break;
                
            case 'payments':
                $customerEmail = $this->getFieldValue($row, 'customer_email') ?? $this->getFieldValue($row, 'email');
                $customerLoginId = $this->getFieldValue($row, 'customer_login_id') ?? $this->getFieldValue($row, 'login_id');
                if (empty($customerEmail) && empty($customerLoginId)) {
                    $errors[] = "Customer email or login_id is required";
                }
                break;
                
            case 'areas':
                if (empty($this->getFieldValue($row, 'name')) && empty($this->getFieldValue($row, 'area'))) {
                    $errors[] = "Area name is required";
                }
                break;
                
            case 'packages':
                if (empty($this->getFieldValue($row, 'name'))) {
                    $errors[] = "Package name is required";
                }
                if (empty($this->getFieldValue($row, 'company_name'))) {
                    $errors[] = "Company name is required";
                }
                break;
                
            case 'employees':
                $email = $this->getFieldValue($row, 'email');
                $loginId = $this->getFieldValue($row, 'login_id');
                if (empty($email) && empty($loginId)) {
                    $errors[] = "Email or Login ID is required";
                }
                break;
        }
        
        return $errors;
    }

    /**
     * Generate a unique temporary NIC (max 15 characters)
     * Format: TMP + last 9 digits of timestamp + 3 random alphanumeric = 15 chars
     */
    protected function generateTempNic(string $identifier = ''): string
    {
        // Get microtime and remove decimal point
        $microtime = str_replace('.', '', microtime(true));
        // Use last 9 digits for uniqueness
        $timestamp = substr($microtime, -9);
        // Generate 3 random alphanumeric characters
        $random = strtoupper(substr(base_convert(rand(1000, 9999), 10, 36), 0, 3));
        
        // Format: TMP + 9 digits + 3 random = 15 characters
        return 'TMP' . $timestamp . $random;
    }

    /**
     * Read file and return array of rows
     */
    protected function readFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if ($extension === 'csv') {
            return $this->readCsv($path);
        } else {
            // For xlsx/xls, use PhpSpreadsheet
            return $this->readExcel($path);
        }
    }

    /**
     * Read Excel file (xlsx, xls)
     */
    protected function readExcel(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $worksheet = $spreadsheet->getActiveSheet();
        
        $data = [];
        $header = [];
        
        foreach ($worksheet->getRowIterator() as $row) {
            $rowData = [];
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            
            foreach ($cellIterator as $cell) {
                $rowData[] = $cell->getFormattedValue();
            }
            
            if ($row->getRowIndex() === 1) {
                // Header row - normalize keys
                $header = array_map(function ($key) {
                    return strtolower(trim($key));
                }, $rowData);
            } else {
                // Data rows
                if (count($rowData) === count($header)) {
                    $data[] = array_combine($header, $rowData);
                }
            }
        }
        
        return $data;
    }

    /**
     * Read CSV file
     */
    protected function readCsv(string $path): array
    {
        $data = [];
        $handle = fopen($path, 'r');
        
        if ($handle === false) {
            throw new \Exception('Could not open file');
        }

        // Read header row
        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new \Exception('File is empty or invalid');
        }

        // Normalize header keys (trim and lowercase)
        $header = array_map(function ($key) {
            return strtolower(trim($key));
        }, $header);

        // Read data rows
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) {
                continue; // Skip malformed rows
            }

            $data[] = array_combine($header, $row);
        }

        fclose($handle);
        return $data;
    }

    /**
     * Download template file
     */
    public function downloadTemplate(string $module): StreamedResponse
    {
        $headers = $this->getTemplateHeaders($module);
        $exampleRows = $this->getTemplateExampleRows($module);
        
        return response()->streamDownload(function () use ($headers, $exampleRows) {
            $output = fopen('php://output', 'w');
            
            // Write header row
            fputcsv($output, $headers);
            
            // Write example rows with dummy data
            foreach ($exampleRows as $row) {
                fputcsv($output, $row);
            }
            
            fclose($output);
        }, "{$module}_template.csv", [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Get template headers for a module
     */
    protected function getTemplateHeaders(string $module): array
    {
        return match ($module) {
            'customers' => [
                'name', 'email', 'login_id', 'password', 'nic', 'phone', 'alternative_phone',
                'address', 'area', 'fee_amount', 'payment_date', 'panel_id', 'panel_password', 'status'
            ],
            'subscriptions' => [
                'customer_email', 'customer_login_id', 'customer_phone', 'package_company_name', 'package_name', 'package_description',
                'package_speed', 'package_purchase_price', 'package_sale_price',
                'supervisor_email', 'supervisor_phone', 'start_date', 'end_date', 'status'
            ],
            'payments' => [
                'customer_email', 'customer_login_id', 'customer_phone', 'employee_email', 'employee_phone', 'collector_email', 'collector_phone',
                'subscription_id', 'amount', 'balance_after', 'discount', 'late_fee',
                'slip_no', 'pay_date'
            ],
            'areas' => [
                'name', 'parent_area', 'coverage_map'
            ],
            'packages' => [
                'company_name', 'name', 'description', 'speed', 'purchase_price', 'sale_price', 'is_active'
            ],
            'employees' => [
                'name', 'email', 'login_id', 'password', 'nic', 'phone', 'alternative_phone',
                'address', 'area', 'designation', 'status'
            ],
            default => [],
        };
    }

    /**
     * Get example rows with dummy data for template
     */
    protected function getTemplateExampleRows(string $module): array
    {
        return match ($module) {
            'customers' => [
                [
                    'John Doe',
                    'john.doe@example.com',
                    'john.doe',
                    'password123',
                    '12345-1234567-1',
                    '0300-1234567',
                    '0301-7654321',
                    '123 Main Street, City',
                    'Downtown',
                    '5000',
                    '2024-02-15',
                    'PANEL001',
                    'panelpass123',
                    'active'
                ],
                [
                    'Jane Smith',
                    'jane.smith@example.com',
                    'jane.smith',
                    'password123',
                    '12345-1234567-2',
                    '0300-9876543',
                    '',
                    '456 Oak Avenue, City',
                    'Uptown',
                    '6000',
                    '2024-02-20',
                    'PANEL002',
                    'panelpass456',
                    'active'
                ],
            ],
            'subscriptions' => [
                [
                    'john.doe@example.com',
                    'john.doe',
                    '0300-1234567',
                    'ISP Company',
                    'Premium Internet',
                    'High-speed internet package',
                    '50 Mbps',
                    '4000',
                    '5000',
                    'supervisor@example.com',
                    '0300-1111111',
                    '2024-01-01',
                    '2024-12-31',
                    'active'
                ],
                [
                    'jane.smith@example.com',
                    'jane.smith',
                    '0300-9876543',
                    'ISP Company',
                    'Basic Internet',
                    'Standard internet package',
                    '25 Mbps',
                    '3000',
                    '4000',
                    'supervisor@example.com',
                    '0300-1111111',
                    '2024-02-01',
                    '2025-01-31',
                    'active'
                ],
            ],
            'payments' => [
                [
                    'john.doe@example.com',
                    'john.doe',
                    '0300-1234567',
                    'employee@example.com',
                    '0300-2222222',
                    'collector@example.com',
                    '0300-3333333',
                    '1',
                    '5000',
                    '0',
                    '0',
                    '0',
                    'SLIP001',
                    '2024-02-15'
                ],
                [
                    'jane.smith@example.com',
                    'jane.smith',
                    '0300-9876543',
                    'employee@example.com',
                    '0300-2222222',
                    'collector@example.com',
                    '0300-3333333',
                    '2',
                    '4000',
                    '0',
                    '500',
                    '0',
                    'SLIP002',
                    '2024-02-20'
                ],
            ],
            'areas' => [
                [
                    'Downtown',
                    '',
                    '{"lat": 24.8607, "lng": 67.0011}'
                ],
                [
                    'Uptown',
                    'Downtown',
                    '{"lat": 24.9000, "lng": 67.0500}'
                ],
                [
                    'Suburb',
                    'Uptown',
                    '{"lat": 24.8500, "lng": 67.0100}'
                ],
            ],
            'packages' => [
                [
                    'ISP Company',
                    'Basic Internet',
                    'Standard internet package for home use',
                    '25 Mbps',
                    '3000',
                    '4000',
                    '1'
                ],
                [
                    'ISP Company',
                    'Premium Internet',
                    'High-speed internet package for businesses',
                    '50 Mbps',
                    '4000',
                    '5000',
                    '1'
                ],
                [
                    'ISP Company',
                    'Ultra Internet',
                    'Ultra-fast internet package',
                    '100 Mbps',
                    '6000',
                    '8000',
                    '1'
                ],
            ],
            'employees' => [
                [
                    'Ahmed Khan',
                    'ahmed.khan@example.com',
                    'ahmed.khan',
                    'password123',
                    '12345-1234567-3',
                    '0300-1111111',
                    '0301-2222222',
                    '789 Park Road, City',
                    'Downtown',
                    'Field Technician',
                    'active'
                ],
                [
                    'Fatima Ali',
                    'fatima.ali@example.com',
                    'fatima.ali',
                    'password123',
                    '12345-1234567-4',
                    '0300-3333333',
                    '',
                    '321 Garden Street, City',
                    'Uptown',
                    'Customer Support',
                    'active'
                ],
            ],
            default => [],
        };
    }
}

