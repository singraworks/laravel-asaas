<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

enum SplitCancellationReason: string
{
    case BankAccountAwaitingAuthorization = 'BANK_ACCOUNT_AWAITING_AUTHORIZATION';
    case BankAccountPending = 'BANK_ACCOUNT_PENDING';
    case BankAccountRejected = 'BANK_ACCOUNT_REJECTED';
    case CheckoutValidationFailed = 'CHECKOUT_VALIDATION_FAILED';
    case CustomerDocumentsPending = 'CUSTOMER_DOCUMENTS_PENDING';
    case CustomerDocumentsRejected = 'CUSTOMER_DOCUMENTS_REJECTED';
    case ExternalAuthorizationRefused = 'EXTERNAL_AUTHORIZATION_REFUSED';
    case ManualCancellation = 'MANUAL_CANCELLATION';
    case PaymentDeleted = 'PAYMENT_DELETED';
    case PaymentOverdue = 'PAYMENT_OVERDUE';
    case PaymentReceivedInCash = 'PAYMENT_RECEIVED_IN_CASH';
    case PaymentRefunded = 'PAYMENT_REFUNDED';
    case ValueDivergenceBlock = 'VALUE_DIVERGENCE_BLOCK';
    case WalletRemovedFromOutsideArrangementAllowList = 'WALLET_REMOVED_FROM_OUTSIDE_ARRANGEMENT_ALLOW_LIST';
    case WalletUnableToReceive = 'WALLET_UNABLE_TO_RECEIVE';
}
