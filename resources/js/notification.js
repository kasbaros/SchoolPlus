window.Echo.private(`App.Models.User.${userId}`).notification(notification => {
  if (notification.type === 'student_code_migration') {

    showNotification({
      title: notification.title,
      message: `Student ${notification.student_name}'s code updated from ${notification.old_code} to ${notification.new_code}`,
      type: 'info'
    });


    updateNotificationCount();
  }
});
