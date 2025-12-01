# **Flash Sale API (Laravel 12)**

A concurrency-safe API designed to handle high-demand flash sales. This project implements pessimistic locking to prevent overselling, idempotent webhook handling, and eventual consistency for distributed payments.

## **Assumptions & Invariants Enforced**

To guarantee correctness under load, the system enforces the following strict invariants:

1. **Inventory Source of Truth:**  
   * **Invariant:** The MySQL products table is the absolute source of truth.  
   * **Enforcement:** All write operations (Holds/Orders) use lockForUpdate() (Pessimistic Locking). This forces database-level serialization, preventing race conditions where multiple requests read the same available stock simultaneously.  
2. **Data Integrity:**  
   * **Invariant:** Stock can never be negative.  
   * **Enforcement:** The database column stock is unsignedInteger. Combined with the transaction lock, this makes it impossible to sell more items than exist.  
   * **Invariant:** A hold can only be converted to an order once.  
   * **Enforcement:** A unique database constraint on orders.hold_id.  
3. **Webhook Idempotency & Consistency:**  
   * **Assumption:** The payment provider sends a unique idempotency_key with every request.  
   * **Enforcement:** A unique constraint on the webhook_events table ensures we never process the same payment twice (rejections occur at the database level).  
   * **Out-of-Order Handling:** If a webhook arrives *before* the order exists (due to network latency), the event is stored blindly. The OrderController is responsible for checking for "waiting" events upon order creation, ensuring the final state is always consistent.

## **How to Run the App**

### **1. Setup**

- Install Dependencies

  ``  composer install
  ``
- **Configure Environment**

   ``cp .env.example .env  
   `` 

- Edit 

  ``.env to set DB_DATABASE=flash, DB_USERNAME=root, etc.
  ``

- **Database Setup (Migrate & Seed iPhone 15 Pro)**

  `` php artisan migrate --seed --class=ProductSeeder
  ``
### **2. Start Application**
   ``php artisan serve
   ``

Base URL: http://127.0.0.1:8000/api

### **3. Start Background Worker (Expiry)**

Holds expire after 2 minutes. To process expirations automatically:

``
php artisan schedule:work
``

**Or run manually for testing:* php artisan holds:release*

##  **How to Run Tests**

This project uses **Pest** for automated testing. The test suite specifically targets concurrency and edge cases.


   ``
    php artisan test
   ``

**Key Scenarios Verified:**

1. **Concurrency Stress Test:** Simulates parallel requests trying to buy the last remaining item. Verifies that only one succeeds and the rest receive 409 Conflict.  
2. **Race Condition (Time Travel):** Simulates a scenario where the payment webhook arrives milliseconds *before* the order is created in the database. Verifies the order is correctly marked as paid immediately upon creation.

##  **Logs & Metrics**
Per the requirements, structured logging is used to track contention and flow logic.

### **Where to view logs:**

All application logs are written to the standard Laravel log file:  
File: storage/logs/laravel.log

### **Key Log Entries to Watch:**

You can tail the log file to observe the system handling edge cases in real-time:

* **Duplicate Webhooks:**  
  * *Log:* Duplicate webhook received: {key}  
  * *Meaning:* The system successfully identified and rejected a retried payment event.  
* **Out-of-Order Events:**  
  * *Log:* Webhook arrived before Order: Hold ID {id}  
  * *Meaning:* A payment arrived early. The system stored it and will reconcile it when the order is created.  
* **Stock Release:**  
  * *Log:* Released Hold ID: {id} (Qty: {qty})  
  * *Meaning:* The background scheduler successfully reclaimed stock from an expired hold.