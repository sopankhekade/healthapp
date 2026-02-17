import 'package:equatable/equatable.dart';

class TicketModel extends Equatable {
  const TicketModel({
    required this.id,
    required this.subject,
    this.status,
    this.lastMessageAt,
    this.createdAt,
  });

  final int id;
  final String subject;
  final String? status;
  final String? lastMessageAt;
  final String? createdAt;

  factory TicketModel.fromJson(Map<String, dynamic> json) {
    return TicketModel(
      id: json['id'] as int,
      subject: json['subject'] as String? ?? 'Support',
      status: json['status'] as String?,
      lastMessageAt: json['last_message_at'] as String?,
      createdAt: json['created_at'] as String?,
    );
  }

  @override
  List<Object?> get props => [id, subject];
}

class ChatMessageModel extends Equatable {
  const ChatMessageModel({
    required this.id,
    required this.body,
    required this.isFromUser,
    this.sentAt,
  });

  final int id;
  final String body;
  final bool isFromUser;
  final String? sentAt;

  factory ChatMessageModel.fromJson(Map<String, dynamic> json) {
    return ChatMessageModel(
      id: json['id'] as int,
      body: json['body'] as String? ?? json['message'] as String? ?? '',
      isFromUser: json['is_from_user'] as bool? ?? false,
      sentAt: json['sent_at'] as String? ?? json['created_at'] as String?,
    );
  }

  @override
  List<Object?> get props => [id, body, isFromUser];
}
