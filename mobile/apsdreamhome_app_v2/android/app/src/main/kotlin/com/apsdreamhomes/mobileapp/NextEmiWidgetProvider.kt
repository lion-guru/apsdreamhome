package com.apsdreamhomes.mobileapp

import android.app.PendingIntent
import android.appwidget.AppWidgetManager
import android.appwidget.AppWidgetProvider
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.widget.RemoteViews

/**
 * Home-screen widget showing the next EMI date and amount.
 *
 * The Flutter side pushes fresh values over the "apsdreamhome/home_widget"
 * method channel; this provider only renders whatever was last stored in
 * shared preferences. It never computes EMI on its own, so it can never
 * show a fabricated number.
 */
class NextEmiWidgetProvider : AppWidgetProvider() {
    override fun onUpdate(
        context: Context,
        appWidgetManager: AppWidgetManager,
        appWidgetIds: IntArray,
    ) {
        for (id in appWidgetIds) {
            appWidgetManager.updateAppWidget(id, buildViews(context))
        }
    }

    companion object {
        const val PREFS = "aps_next_emi_widget"
        const val KEY_TITLE = "title"
        const val KEY_DATE = "date"
        const val KEY_AMOUNT = "amount"

        fun buildViews(context: Context): RemoteViews {
            val views = RemoteViews(context.packageName, R.layout.next_emi_widget)
            val prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
            val title = prefs.getString(KEY_TITLE, null)
            val date = prefs.getString(KEY_DATE, null)
            val amount = prefs.getString(KEY_AMOUNT, null)

            views.setTextViewText(
                R.id.widget_emi_title,
                if (title.isNullOrBlank()) "Next EMI" else title,
            )
            views.setTextViewText(R.id.widget_emi_amount, amount ?: "")
            views.setTextViewText(
                R.id.widget_emi_date,
                if (date.isNullOrBlank()) "Open the app once to see your EMI" else date,
            )

            val intent = Intent(context, MainActivity::class.java)
            val pending = PendingIntent.getActivity(
                context,
                0,
                intent,
                PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
            )
            views.setOnClickPendingIntent(R.id.widget_root, pending)
            return views
        }

        fun updateAll(context: Context) {
            val manager = AppWidgetManager.getInstance(context)
            val ids = manager.getAppWidgetIds(
                ComponentName(context, NextEmiWidgetProvider::class.java),
            )
            for (id in ids) {
                manager.updateAppWidget(id, buildViews(context))
            }
        }
    }
}
