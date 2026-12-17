# HouseMatch – House Rental Recommendation System

A comprehensive web-based rental property recommendation platform designed to help tenants easily discover suitable houses, flats, or rooms according to their budget, location, and lifestyle requirements. Built with **PHP, MySQL, Bootstrap 5, and JavaScript**, featuring an intelligent **Multi-Criteria Utility & K-Nearest Neighbors (KNN)** matching engine.

---

## 🚀 Key Features

### 1. Tenant Features
* **Personalized AI Recommendation Engine:** Calculates a transparent compatibility percentage (e.g., **96% Match**) comparing user preferences against available listings.
* **Match Breakdown:** Visualizes why a property was recommended with individual scores for budget fit, location proximity, layout/rooms, and amenities overlap.
* **Advanced Search & Multi-Filter:** Filter by city, rent range, bedrooms, bathrooms, house type, furnishing, and facilities (Wi-Fi, parking, 24/7 water, kitchen, AC, security, balcony, power backup, gym).
* **Detailed Property View:** High-resolution image carousel, complete specifications, verified landlord contact, interactive map preview, and tenant reviews.
* **Side-by-Side Property Comparison Matrix:** Compare up to 4 properties simultaneously across pricing, layout, and a full facilities checklist.
* **Wishlist / Favorites:** Bookmark properties with real-time AJAX toggling.
* **Direct Enquiries & Booking:** Send rental enquiries with target move-in dates and message landlords.
* **Online Booking Advance with eSewa:** Instant token or advance rental payments using official eSewa v2 test gateway with cryptographic HMAC-SHA256 signature verification and printable receipts.
* **Ratings & Reviews:** Rate properties (1-5 stars) and write feedback.

### 2. Property Owner / Landlord Dashboard
* **Separate Landlord Portal:** Dedicated dashboard displaying listing impressions, active properties, and tenant inquiries.
* **Manage Listings (CRUD):** Add, update, view, or remove properties.
* **Availability Toggle:** Easily mark listings as *Available*, *Rented*, or *Under Maintenance*.
* **Facilities & Gallery Manager:** Specify comprehensive amenities and gallery photos.
* **Enquiry Management & Responses:** Review messages from tenants, update visit status (*Pending, Contacted, Visit Scheduled, Declined*), and send direct replies.

### 3. Administrator Moderation Panel
* **Platform Analytics & Statistics:** Total listings, active tenants, property owners, and inquiries.
* **Interactive Visualizations:** Chart.js graphs displaying property distribution by house type and location popularity.
* **Listings Moderation Queue:** Review, approve, reject, feature, or delete property submissions.
* **User Management:** View all registered tenants and landlords, and toggle account activation or suspension.
* **Review Moderation:** Approve, hide, or remove tenant reviews and comments.

---

## 🧠 Recommendation & Matching Algorithm

HouseMatch implements a **Content-Based Recommendation Engine** using the **Cosine Similarity Vector Space Model (VSM)**:

### 1. Cosine Similarity Algorithm (Primary Recommendation Model)
The system models tenant search preferences and property listings as high-dimensional feature vectors in an $n$-dimensional Euclidean space:
$$\vec{U} = [w_1 u_{\text{rent}}, w_2 u_{\text{bed}}, w_3 u_{\text{bath}}, w_4 u_{\text{size}}, w_5 u_{\text{loc}}, w_6 u_{\text{type}}, \vec{w}_{\text{amenities}} \vec{u}_{\text{amenities}}]$$
$$\vec{P} = [w_1 p_{\text{rent}}, w_2 p_{\text{bed}}, w_3 p_{\text{bath}}, w_4 p_{\text{size}}, w_5 p_{\text{loc}}, w_6 p_{\text{type}}, \vec{w}_{\text{amenities}} \vec{p}_{\text{amenities}}]$$

The algorithm calculates the cosine of the angle $\theta$ between the user's requirement vector $\vec{U}$ and candidate property vector $\vec{P}$:

$$\text{Cosine Similarity } \cos(\theta) = \frac{\vec{U} \cdot \vec{P}}{\|\vec{U}\| \|\vec{P}\|} = \frac{\sum_{i=1}^{n} U_i P_i}{\sqrt{\sum_{i=1}^{n} U_i^2} \sqrt{\sum_{i=1}^{n} P_i^2}}$$

- **Range:** $\cos(\theta) \in [0.0, 1.0]$ where $1.0$ indicates identical vector direction (100% compatibility).
- **Match Percentage:** $\text{Score} = \text{round}(\cos(\theta) \times 100)\%$.
- Properties are ranked in descending order of similarity score.

### 2. K-Nearest Neighbors (KNN) Distance Metric (Alternative Model)
The system also provides an alternative distance-based matching approach using Weighted Euclidean Distance:
$$d(\vec{u}, \vec{p}) = \sqrt{\sum w_i (u_i - p_i)^2}$$
$$\text{Similarity \%} = \frac{1}{1 + 2.2 \times d(\vec{u}, \vec{p})} \times 100\%$$

---

## 🛠️ Technology Stack
* **Frontend:** HTML5, CSS3, JavaScript (ES6+), Bootstrap 5.3, FontAwesome 6, Chart.js.
* **Backend:** PHP 8.0+ (PDO, Object-Oriented & Procedural, Bcrypt hashing).
* **Database:** MySQL 5.7+ / MariaDB 10.4+ (Indexed relational schema with foreign key cascades).

---

## 📁 Project Directory Structure

```
d:/6thsem/
├── index.php                     # Homepage & featured recommendations
├── browse.php                    # Multi-filter search & property catalog
├── property-details.php          # Detailed view, gallery, owner info, reviews
├── recommendations.php           # Recommendation Hub & algorithm breakdown
├── compare.php                   # Side-by-side comparison matrix
├── favorites.php                 # Saved wishlist
├── my-enquiries.php              # Tenant enquiry history
├── login.php                     # Login portal (with 1-click demo logins)
├── register.php                  # User & Landlord registration
├── profile.php                   # Matching preference tuning
├── logout.php                    # Session destroy
│
├── owner/                        # Property Owner / Landlord Dashboard
│   ├── index.php                 # Landlord overview & metrics
│   ├── my-properties.php         # Manage listings
│   ├── add-property.php          # Add new listing
│   ├── edit-property.php         # Edit listing
│   └── enquiries.php             # Enquiries inbox & replies
│
├── admin/                        # Administrator Panel
│   ├── index.php                 # Admin dashboard & Chart.js analytics
│   ├── properties.php            # Listings moderation (Approve/Reject)
│   ├── users.php                 # User management (Active/Banned)
│   └── reviews.php               # Review moderation
│
├── api/                          # AJAX endpoints
│   ├── toggle-favorite.php       # Wishlist toggler
│   ├── submit-enquiry.php        # Enquiry submission handler
│   └── submit-review.php         # Review submission handler
│
├── config/
│   ├── db.php                    # PDO database connection
│   ├── config.php                # App constants & flash messaging
│   └── auth.php                  # RBAC session authentication guards
│
├── includes/
│   ├── header.php                # Global responsive navigation
│   ├── footer.php                # Global footer & scripts
│   ├── recommendation-engine.php # Core MAUT & KNN Matching Algorithms
│   └── helpers.php               # Card renderer, formatting & helpers
│
├── database/
│   ├── schema.sql                # Complete SQL schema & seed data
│   └── setup.php                 # 1-Click web & CLI database installer
│
└── assets/
    ├── css/style.css             # Modern styling & design tokens
    └── js/main.js                # Interactivity, compare tray, toasts
```

---

## ⚙️ Setup & Installation Instructions

### Method 1: Using XAMPP (Recommended)
1. Ensure Apache and MySQL are running in XAMPP.
2. If your project is placed at `d:\6thsem`, either:
   - Create a virtual host or symlink in `C:\xampp\htdocs\6thsem` or `D:\xampp\htdocs\6thsem`
   - Or start PHP's built-in server (Method 2).
3. Open your browser and navigate to:
   ```
   http://localhost/6thsem/database/setup.php
   ```
4. Click **Run 1-Click Database Setup & Seed**. The database `housematch_db` will be created with all tables and realistic demo listings!

### Method 2: Using PHP Built-in Server
1. Open PowerShell / Command Prompt in this folder (`d:\6thsem`):
   ```powershell
   & "D:\xampp\php\php.exe" -S localhost:8000
   ```
2. Open your browser and visit:
   ```
   http://localhost:8000/database/setup.php
   ```
3. Click setup to initialize the database, then visit `http://localhost:8000/index.php`.

---

## 🔑 Default Demo Accounts

All demo accounts use password: `password123` (or use the 1-click login buttons on the login page):

| Role | Email | Password | Description |
| :--- | :--- | :--- | :--- |
| **System Admin** | `admin@housematch.com` | `password123` | Full administrative control, analytics, moderation |
| **Landlord / Owner** | `rajesh.owner@gmail.com` | `password123` | Lists houses, manages tenant visits & enquiries |
| **Tenant** | `aarav.tenant@gmail.com` | `password123` | Configured preference profile, 96% matches |

---

## 🎓 Academic Defense & Viva Q&A Guide

**Q1: How does the recommendation algorithm calculate the percentage score?**  
*Answer:* The engine extracts the tenant's preferences (budget range, location, preferred bedrooms, and essential amenities) and applies weighted multi-attribute utility theory. Each criterion produces a sub-score from 0 to 100, which is weighted according to tenant priority. The overall score is the weighted average, providing a 0–100% compatibility rating.

**Q2: How does the system handle security against SQL Injection?**  
*Answer:* The backend strictly uses **PHP PDO with prepared statements and parameter binding** for all database queries, preventing raw SQL concatenation and SQL injection vulnerabilities. Passwords are encrypted with standard **Bcrypt** (`password_hash` and `password_verify`).

**Q3: Can the recommendation engine scale to Machine Learning?**  
*Answer:* Yes. HouseMatch includes both a Multi-Criteria Weighted Model and an implementation of **K-Nearest Neighbors (KNN)** using normalized Euclidean distance over multidimensional feature vectors. It can easily be interfaced with a Python microservice (scikit-learn) via JSON API if needed.
