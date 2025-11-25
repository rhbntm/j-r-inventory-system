# Business & Usage Context Documentation

## Overview
This document provides the *business background, purpose, and target users* of the **Inventory System** project. It is intended as high-level documentation for developers, AI assistants, and collaborators who may work on or extend the project in the future.

It explains **why the system exists**, **who it serves**, and **what business processes it supports**, specifically within the context of an online clothing shop that sells through Shopee and conducts live-selling sessions.

---

# 1. Business Background
This system is being developed for use by two individuals running a small online clothing business. The business operates primarily through:

- **Shopee product listings**, and
- **Shopee live-selling sessions**, where clothing items are sold in real time.

The store maintains a rotating and frequently updated inventory of clothing items (various sizes, colors, fabrics, and styles). Accurate stock tracking is important because:

- Items often sell quickly during live sessions.
- Variants (size, color, fabric type) must be tracked precisely.
- Multiple people handle stock and packing.
- Shopee’s built-in inventory system does not reliably sync or match the internal workflow.

This inventory system provides a **custom, accurate, centralized stock management tool** shared between the two business partners.

---

# 2. Primary Users
The system is specifically built for:

### **1. The Business Owner**
- Manages product listings
- Records stock-in and stock-out events
- Reviews inventory levels
- Prepares items for live selling

### **2. The Business Partner**
- Helps track stock during/after live sessions
- Uses the interface to update stock movements
- Monitors which items have low stock
- Participates in product intake and classification

Both will access the same system, typically using:
- Laptop or desktop during live sessions
- Mobile browser (less frequently) for quick updates

---

# 3. Business Goals of the Inventory System
The system is being built to solve real workflow problems in a clothing resale environment. The key goals are:

## **1. Maintain Accurate Inventory at All Times**
Shopee's inventory tools are insufficient for real-time selling. This system serves as the **source of truth** for stock levels.

## **2. Simplify Stock Movements During Live Selling**
During Shopee live sessions, items sell quickly. The system must allow:
- Rapid entry of OUT movements
- Quick stock checking
- Easy corrections if mistakes occur

## **3. Track Product Attributes in Detail**
Clothing items often share the same name but differ by:
- Size
- Color
- Fabric type

The system allows detailed classification so stock accuracy is not compromised.

## **4. Handle Bulk Restocks Efficiently**
When new items arrive from suppliers, stock-in operations should be:
- Fast
- Error‑resistant
- Organized

## **5. Support Business Growth and Organization**
This custom system ensures the business can:
- Add more product categories or variants
- Track history of inventory changes
- Export data for reporting
- Add more users in the future if needed

---

# 4. Expected Workflow Integration
This system is intended to be used alongside Shopee workflows.

### **A. Before Live Selling**
Users will:
- Check current stock
- Ensure correct products exist in the system
- Prepare listings or labels for items to show

### **B. During Live Selling**
Users will:
- Update stock-out events in real time or shortly after
- Use the system to confirm remaining stock
- Track which items need restocking

### **C. After Live Selling**
Users will:
- Finalize all stock-out entries
- Export reports if needed
- Compare internal numbers with Shopee sales

### **D. During Restock / Supplier Delivery**
Users will:
- Record new stock-in movements
- Add new product variations if necessary
- Update pricing or attributes

---

# 5. Alignment With Technical Features
The system’s technical design is intentionally chosen to match the business workflow:

### **Laravel + Filament Admin Panel**
Provides quick CRUD operations and a clean UI for non-technical users.

### **Product & StockMovement Models**
Automatically maintain accurate stock based on in/out movements.

### **Excel Exports**
Enables quick review or accounting outside the system.

### **Tags & Variants (Future Enhancements)**
Clothing shops require multi-variant product support; the current architecture allows easy extension.

### **Dashboard Widgets (Future)**
Useful for tracking:
- Low stock items
- Best-selling variants
- Recently added products

---

# 6. Long-Term Vision
This inventory system is designed to grow with the business.
Future potential extensions include:
- Barcode/QR code printing
- Supplier management
- Cost and profit analysis
- Shopee API integration
- Sales reporting dashboards
- Multi-branch stock management

The system should remain:
- Easy to maintain
- Easy to teach to new helpers
- Reliable during high-activity periods (especially live selling)

---

# 7. Summary
This project is a **custom-built inventory solution** tailored specifically for a **two-person clothing business operating on Shopee**, with a strong focus on:
- Accuracy
- Speed
- Simplicity
- Clothing-specific product attributes
- Real-time stock integrity during live selling events

This document provides essential business context to help future developers or AI assistants understand how the system is used and why it is structured this way.

