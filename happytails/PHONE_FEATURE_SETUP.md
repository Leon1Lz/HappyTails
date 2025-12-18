# Phone Number Feature - Setup Guide

## Step 1: Update Database
1. Open **phpMyAdmin** in your browser
2. Go to your `happytails_db` database
3. Click the **SQL** tab
4. Copy and paste this command:

```sql
ALTER TABLE bookings ADD COLUMN phone_number VARCHAR(20) AFTER customer_name;
```

5. Click **Go** to execute

## Step 2: Done!
All PHP files have been updated. The system now:
- ✅ Asks for phone number when booking
- ✅ Displays phone in admin dashboard
- ✅ Displays phone in customer bookings list
- ✅ Stores phone number in database

## Features Added:
- Phone field in booking form (required)
- Phone displayed in admin dashboard table
- Phone displayed in customer's "My Bookings" page
- Uses `??` operator to show "—" if phone is missing for old bookings

## Format:
Phone accepts any format: +63 9xx xxxx xxxx, (09) xxxx xxxx, etc.
