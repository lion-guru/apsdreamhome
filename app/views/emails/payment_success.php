<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
        .payment-card { background: white; padding: 25px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 15px rgba(0,0,0,0.1); border-left: 5px solid #28a745; }
        .amount { font-size: 2rem; font-weight: bold; color: #28a745; }
        .button { display: inline-block; background: #007bff; color: white; padding: 12px 25px; text-decoration: none; border-radius: 25px; margin: 15px 5px; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Payment Successful!</h1>
            <p>Your payment has been processed successfully</p>
        </div>

        <div class="content">
            <div class="payment-card">
                <h3>Payment Details</h3>
                <p><strong>Booking ID:</strong> #{{booking_id}}</p>
                <p><strong>Property:</strong> {{property_title}}</p>
                <p><strong>Amount Paid:</strong> <span class="amount">&#8377;{{amount}}</span></p>
                <p><strong>Transaction ID:</strong> {{transaction_id}}</p>
                <p><strong>Payment Date:</strong> {{payment_date}}</p>
            </div>

            <h3>Hi {{name}}!</h3>

            <p>Thank you for your payment to APS Dream Home. Your transaction has been successfully processed.</p>

            <div>
                <p><strong>What happens next?</strong></p>
                <ul>
                    <li>You will receive a confirmation SMS shortly</li>
                    <li>Your booking/agent will contact you within 24 hours</li>
                    <li>All transaction details are saved in your account</li>
                </ul>
            </div>

            <div>
                <span class="button" title="Receipt download is not available yet">Download Receipt</span>
                <a href="{{dashboard_url}}" class="button">View Dashboard</a>
            </div>

            <p>If you have any questions about your payment, please contact our support team:</p>
            <p>Email: {{company_email}}<br>
               Phone: {{company_phone}}</p>
        </div>

        <div class="footer">
            <p>Payment processed by APS Dream Home Payment Gateway</p>
            <p>Transaction ID: {{transaction_id}}</p>
            <p>&copy; {{year}} APS Dream Home. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
